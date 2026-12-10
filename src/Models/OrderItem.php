<?php
namespace App\Models;

use App\Config\Database;

final class OrderItem {
    public static function forOrder(int $orderId): array {
        $stmt = Database::pdo()->prepare(
            'SELECT i.item_id, i.order_id, i.product_id, i.quantity, i.unit_price,
                    p.name, p.unit, (i.quantity * i.unit_price) AS line_total
             FROM order_items i JOIN products p ON p.product_id = i.product_id
             WHERE i.order_id = :id ORDER BY i.item_id'
        );
        $stmt->execute(['id' => $orderId]);
        return $stmt->fetchAll();
    }
    public static function find(int $itemId): ?array {
        $stmt = Database::pdo()->prepare('SELECT * FROM order_items WHERE item_id = :id');
        $stmt->execute(['id' => $itemId]);
        return $stmt->fetch() ?: null;
    }
    public static function findLine(int $orderId, int $productId): ?array {
        $stmt = Database::pdo()->prepare('SELECT * FROM order_items WHERE order_id = :o AND product_id = :p');
        $stmt->execute(['o' => $orderId, 'p' => $productId]);
        return $stmt->fetch() ?: null;
    }
    public static function count(int $orderId): int {
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM order_items WHERE order_id = :id');
        $stmt->execute(['id' => $orderId]);
        return (int)$stmt->fetchColumn();
    }
    public static function create(int $orderId, int $productId, int $qty, float $unitPrice): int {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (:o, :p, :q, :u)'
        );
        $stmt->execute(['o' => $orderId, 'p' => $productId, 'q' => $qty, 'u' => $unitPrice]);
        return (int)Database::pdo()->lastInsertId();
    }
    public static function setQuantity(int $itemId, int $qty): void {
        $stmt = Database::pdo()->prepare('UPDATE order_items SET quantity = :q WHERE item_id = :id');
        $stmt->execute(['q' => $qty, 'id' => $itemId]);
    }
    public static function delete(int $itemId): void {
        $stmt = Database::pdo()->prepare('DELETE FROM order_items WHERE item_id = :id');
        $stmt->execute(['id' => $itemId]);
    }
}
