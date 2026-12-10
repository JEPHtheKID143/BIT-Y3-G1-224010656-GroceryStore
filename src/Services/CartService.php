<?php
namespace App\Services;

use App\Models\Product;
use DomainException;

/** The shopping cart lives in the session: [product_id => quantity]. */
final class CartService {
    public const MAX_QTY = 99;

    public static function items(): array { return $_SESSION['cart'] ?? []; }

    /** Total number of units in the cart (shown as the badge in the menu). */
    public static function count(): int { return array_sum(self::items()); }

    public static function add(int $productId, int $qty): void {
        if ($qty < 1) throw new DomainException('Quantity must be at least 1.');
        $existing = self::items()[$productId] ?? 0;
        self::set($productId, $existing + $qty);
    }

    public static function set(int $productId, int $qty): void {
        $product = Product::find($productId);
        if (!$product) throw new DomainException('That product does not exist.');
        if ($qty <= 0) { self::remove($productId); return; }
        if ($qty > self::MAX_QTY) throw new DomainException('You can order at most ' . self::MAX_QTY . ' of one item.');
        $stock = (int)$product['stock'];
        if ($stock <= 0) throw new DomainException($product['name'] . ' is out of stock.');
        if ($qty > $stock) throw new DomainException("Only {$stock} {$product['unit']} of {$product['name']} available.");
        $_SESSION['cart'][$productId] = $qty;
    }

    public static function remove(int $productId): void { unset($_SESSION['cart'][$productId]); }
    public static function clear(): void { unset($_SESSION['cart']); }

    /** @return array{lines:array,total:float,count:int} */
    public static function detailed(): array {
        $cart = self::items();
        $products = Product::findMany(array_keys($cart));
        $lines = []; $total = 0.0;
        foreach ($cart as $pid => $qty) {
            $p = $products[(int)$pid] ?? null;
            if (!$p) { self::remove((int)$pid); continue; }   // product was deleted meanwhile
            $line = (float)$p['price'] * $qty;
            $total += $line;
            $lines[] = [
                'product_id' => (int)$p['product_id'], 'name' => $p['name'], 'category' => $p['category'],
                'unit' => $p['unit'], 'price' => (float)$p['price'], 'stock' => (int)$p['stock'],
                'quantity' => (int)$qty, 'line_total' => $line,
                'insufficient' => $qty > (int)$p['stock'],
            ];
        }
        return ['lines' => $lines, 'total' => round($total, 2), 'count' => self::count()];
    }
}
