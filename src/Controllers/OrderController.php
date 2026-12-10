<?php
namespace App\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\OrderService;
use App\Services\Validator;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\Request;
use App\Support\Response;
use App\Support\View;

final class OrderController {
    public function index(): void {
        Auth::requireLogin();
        $status = Request::str('status', $_GET);
        if ($status !== '' && !Validator::status($status)) $status = '';
        // Customers only ever see their own orders; admins see all.
        $orders = Order::all(Auth::isAdmin() ? null : Auth::id(), $status);
        View::render('orders/index', ['title' => Auth::isAdmin() ? 'All orders' : 'My orders', 'orders' => $orders, 'status' => $status]);
    }

    /** Loads an order and enforces ownership (404 for other customers' orders). */
    private function authorizedOrder(int $id): array {
        Auth::requireLogin();
        $order = Order::find($id);
        if (!$order || (!Auth::isAdmin() && (int)$order['customer_id'] !== Auth::id())) {
            Response::abort(404, 'errors/404');
        }
        return $order;
    }

    public function show(): void {
        $order = $this->authorizedOrder(Request::int('id', $_GET));
        View::render('orders/show', [
            'title'    => 'Order #' . $order['order_id'],
            'order'    => $order,
            'items'    => OrderItem::forOrder((int)$order['order_id']),
            'products' => Auth::isAdmin() ? Product::all() : [],
        ]);
    }

    /** Download an order invoice/receipt as a dependency-free PDF. */
    public function receipt(): void {
        $order = $this->authorizedOrder(Request::int('id', $_GET));
        $items = OrderItem::forOrder((int)$order['order_id']);
        $kind = strtolower(Request::str('type', $_GET)) === 'invoice' ? 'INVOICE' : 'SALES RECEIPT';
        $lines = [
            'FRESHCART - ONLINE GROCERY STORE',
            $kind,
            'Document: ' . $kind . ' #' . (int)$order['order_id'],
            'Date: ' . (string)$order['order_date'],
            'Customer: ' . (string)$order['username'],
            'Email: ' . (string)($order['email'] ?? ''),
            'Delivery address: ' . (string)$order['delivery_address'],
            'Order status: ' . (string)$order['status'],
            str_repeat('-', 72),
            sprintf('%-30s %8s %8s %12s', 'PRODUCT', 'PRICE', 'QTY', 'TOTAL'),
            str_repeat('-', 72),
        ];
        foreach ($items as $item) {
            $name = (string)$item['name'];
            $lines[] = sprintf('%-30s %8s %8s %12s', mb_substr($name, 0, 28),
                number_format((float)$item['unit_price'], 0), (int)$item['quantity'],
                number_format((float)$item['line_total'], 0));
        }
        $lines[] = str_repeat('-', 72);
        $lines[] = 'TOTAL: ' . number_format((float)$order['total'], 0) . ' RWF';
        $lines[] = 'Thank you for shopping with FreshCart!';
        $pdf = $this->makeSimplePdf($lines);
        $filename = strtolower($kind) . '-' . (int)$order['order_id'] . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, no-store, max-age=0');
        echo $pdf;
        exit;
    }

    /** Small built-in PDF writer; avoids Composer or external PDF dependencies. */
    private function makeSimplePdf(array $lines): string {
        $pages = array_chunk($lines, 42);
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $fontId = 3 + count($pages) * 2;
        foreach ($pages as $index => $pageLines) {
            $pageId = 3 + $index * 2;
            $contentId = $pageId + 1;
            $kids[] = $pageId . ' 0 R';
            $stream = "BT\n/F1 10 Tf\n48 790 Td\n14 TL\n";
            foreach ($pageLines as $line) {
                $plain = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)$line) : (string)$line;
                if ($plain === false) $plain = (string)$line;
                $plain = preg_replace('/[^\x20-\x7E]/', '', $plain) ?? '';
                $plain = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $plain);
                $stream .= '(' . $plain . ") Tj\nT*\n";
            }
            $stream .= "ET";
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Resources << /Font << /F1 ' . $fontId . ' 0 R >> >> /Contents ' . $contentId . ' 0 R >>';
            $objects[$contentId] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($pages) . ' >>';
        $objects[$fontId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $size = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        for ($i = 1; $i < $size; $i++) $pdf .= sprintf('%010d 00000 n ', $offsets[$i] ?? 0) . "\n";
        $pdf .= "trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
        return $pdf;
    }

    /** Runs a service action, flashes the result and returns to the order page. */
    private function act(callable $fn, string $okMessage, ?int $orderId = null): never {
        try { $fn(); Flash::set('success', $okMessage); }
        catch (\DomainException $e) { Flash::set('error', $e->getMessage()); }
        Response::redirect($orderId ? "/order-show.php?id={$orderId}" : '/orders.php');
    }

    public function status(): void {
        if (!Request::isPost()) Response::redirect('/orders.php');
        Auth::requireAdmin(); Csrf::require();
        $id = Request::int('id'); $new = Request::str('status');
        $this->act(fn() => OrderService::changeStatus($id, $new), "Order #{$id} is now {$new}.", $id);
    }

    public function cancel(): void {
        if (!Request::isPost()) Response::redirect('/orders.php');
        Auth::requireLogin(); Csrf::require();
        $id = Request::int('id');
        $this->act(fn() => OrderService::cancelByOwner($id, Auth::id()), "Order #{$id} cancelled.", $id);
    }

    public function delete(): void {
        if (!Request::isPost()) Response::redirect('/orders.php');
        Auth::requireAdmin(); Csrf::require();
        $id = Request::int('id');
        $this->act(fn() => OrderService::delete($id), "Order #{$id} deleted.");
    }

    public function address(): void {
        if (!Request::isPost()) Response::redirect('/orders.php');
        Auth::requireAdmin(); Csrf::require();
        $id = Request::int('id'); $addr = Request::str('delivery_address');
        if ($err = Validator::address($addr)) { Flash::set('error', $err); Response::redirect("/order-show.php?id={$id}"); }
        $this->act(function () use ($id, $addr) {
            if (!Order::find($id)) throw new \DomainException('Order not found.');
            Order::setAddress($id, $addr);
        }, 'Delivery address updated.', $id);
    }

    public function itemUpdate(): void {
        if (!Request::isPost()) Response::redirect('/orders.php');
        Auth::requireAdmin(); Csrf::require();
        $oid = Request::int('order_id');
        $this->act(fn() => OrderService::updateItemQuantity(Request::int('item_id'), Request::int('quantity')), 'Line updated.', $oid);
    }

    public function itemRemove(): void {
        if (!Request::isPost()) Response::redirect('/orders.php');
        Auth::requireAdmin(); Csrf::require();
        $oid = Request::int('order_id');
        $this->act(fn() => OrderService::removeItem(Request::int('item_id')), 'Line removed.', $oid);
    }

    public function itemAdd(): void {
        if (!Request::isPost()) Response::redirect('/orders.php');
        Auth::requireAdmin(); Csrf::require();
        $oid = Request::int('order_id');
        $this->act(fn() => OrderService::addItem($oid, Request::int('product_id'), Request::int('quantity')), 'Line added.', $oid);
    }
}
