<?php
namespace App\Services;

use App\Config\Database;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use DomainException;

/**
 * All order business rules live here (multi-tier: controller -> service -> model).
 * Every public method runs inside ONE database transaction.
 */
final class OrderService {

    private static function tx(callable $fn): mixed {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $result = $fn();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    private static function pendingOrder(int $orderId): array {
        $order = Order::find($orderId);
        if (!$order) throw new DomainException('Order not found.');
        if ($order['status'] !== 'Pending') throw new DomainException('Only Pending orders can be changed.');
        return $order;
    }

    /** Checkout: turn the cart into an order, reserve stock, snapshot prices. */
    public static function place(int $customerId, array $cart, string $address): int {
        if (!$cart) throw new DomainException('Your cart is empty.');
        return (int)self::tx(function () use ($customerId, $cart, $address) {
            $products = Product::findMany(array_keys($cart));
            $lines = []; $total = 0.0;
            foreach ($cart as $pid => $qty) {
                $p = $products[(int)$pid] ?? null;
                if (!$p) throw new DomainException('A product in your cart no longer exists.');
                if (!Product::takeStock((int)$pid, (int)$qty))
                    throw new DomainException("Not enough stock for {$p['name']}. Please update your cart.");
                $lines[] = [(int)$pid, (int)$qty, (float)$p['price']];
                $total += (int)$qty * (float)$p['price'];
            }
            $orderId = Order::create($customerId, round($total, 2), $address);
            foreach ($lines as [$pid, $qty, $price]) OrderItem::create($orderId, $pid, $qty, $price);
            return $orderId;
        });
    }

    /** Change status following Order::TRANSITIONS; cancelling returns stock. */
    public static function changeStatus(int $orderId, string $new): void {
        self::tx(function () use ($orderId, $new) {
            $order = Order::find($orderId);
            if (!$order) throw new DomainException('Order not found.');
            if (!in_array($new, Order::TRANSITIONS[$order['status']] ?? [], true))
                throw new DomainException("An order cannot go from {$order['status']} to {$new}.");
            if ($new === 'Cancelled') self::restoreStock($orderId);
            Order::setStatus($orderId, $new);
        });
    }

    public static function cancelByOwner(int $orderId, int $userId): void {
        $order = Order::find($orderId);
        if (!$order || (int)$order['customer_id'] !== $userId) throw new DomainException('Order not found.');
        if ($order['status'] !== 'Pending') throw new DomainException('Only Pending orders can be cancelled.');
        self::changeStatus($orderId, 'Cancelled');
    }

    public static function delete(int $orderId): void {
        self::tx(function () use ($orderId) {
            $order = Order::find($orderId);
            if (!$order) throw new DomainException('Order not found.');
            if (in_array($order['status'], ['Pending', 'Processing'], true)) self::restoreStock($orderId);
            Order::delete($orderId);   // order_items are removed by ON DELETE CASCADE
        });
    }

    // ---------- order_items CRUD (admin, Pending orders only) ----------

    public static function updateItemQuantity(int $itemId, int $qty): void {
        self::tx(function () use ($itemId, $qty) {
            $item = OrderItem::find($itemId);
            if (!$item) throw new DomainException('Order line not found.');
            self::pendingOrder((int)$item['order_id']);
            self::applyQuantity($item, $qty);
            Order::recalculate((int)$item['order_id']);
        });
    }

    public static function removeItem(int $itemId): void {
        self::tx(function () use ($itemId) {
            $item = OrderItem::find($itemId);
            if (!$item) throw new DomainException('Order line not found.');
            self::pendingOrder((int)$item['order_id']);
            if (OrderItem::count((int)$item['order_id']) <= 1)
                throw new DomainException('An order needs at least one line. Cancel or delete the order instead.');
            Product::returnStock((int)$item['product_id'], (int)$item['quantity']);
            OrderItem::delete($itemId);
            Order::recalculate((int)$item['order_id']);
        });
    }

    public static function addItem(int $orderId, int $productId, int $qty): void {
        self::tx(function () use ($orderId, $productId, $qty) {
            self::pendingOrder($orderId);
            $product = Product::find($productId);
            if (!$product) throw new DomainException('Choose a valid product.');
            if ($qty < 1 || $qty > CartService::MAX_QTY) throw new DomainException('Quantity must be between 1 and ' . CartService::MAX_QTY . '.');
            $line = OrderItem::findLine($orderId, $productId);
            if ($line) {
                self::applyQuantity($line, (int)$line['quantity'] + $qty);
            } else {
                if (!Product::takeStock($productId, $qty)) throw new DomainException("Not enough stock for {$product['name']}.");
                OrderItem::create($orderId, $productId, $qty, (float)$product['price']);
            }
            Order::recalculate($orderId);
        });
    }

    // ---------- helpers ----------

    /** Set a line to $qty and move the difference to/from product stock. */
    private static function applyQuantity(array $item, int $qty): void {
        if ($qty < 1 || $qty > CartService::MAX_QTY) throw new DomainException('Quantity must be between 1 and ' . CartService::MAX_QTY . '.');
        $delta = $qty - (int)$item['quantity'];
        if ($delta > 0 && !Product::takeStock((int)$item['product_id'], $delta))
            throw new DomainException('Not enough stock for that increase.');
        if ($delta < 0) Product::returnStock((int)$item['product_id'], -$delta);
        OrderItem::setQuantity((int)$item['item_id'], $qty);
    }

    private static function restoreStock(int $orderId): void {
        foreach (OrderItem::forOrder($orderId) as $i) Product::returnStock((int)$i['product_id'], (int)$i['quantity']);
    }
}
