<?php
namespace App\Models;

use App\Config\Database;

final class Order {
    public const STATUSES = ['Pending', 'Processing', 'Delivered', 'Cancelled'];
    /** Allowed status changes (a finished order can never be re-opened). */
    public const TRANSITIONS = [
        'Pending'    => ['Processing', 'Cancelled'],
        'Processing' => ['Delivered', 'Cancelled'],
        'Delivered'  => [],
        'Cancelled'  => [],
    ];

    /** Admin sees everyone's orders; pass $customerId to restrict to one customer. */
    public static function all(?int $customerId = null, string $status = ''): array {
        $sql = 'SELECT o.order_id, o.customer_id, o.order_date, o.total, o.delivery_address, o.status, u.username
                FROM orders o JOIN users u ON u.user_id = o.customer_id WHERE 1=1';
        $p = [];
        if ($customerId !== null) { $sql .= ' AND o.customer_id = :c'; $p['c'] = $customerId; }
        if ($status !== '')       { $sql .= ' AND o.status = :s';      $p['s'] = $status; }
        $stmt = Database::pdo()->prepare($sql . ' ORDER BY o.order_date DESC, o.order_id DESC');
        $stmt->execute($p);
        return $stmt->fetchAll();
    }
    public static function find(int $id): ?array {
        $stmt = Database::pdo()->prepare(
            'SELECT o.*, u.username, u.email FROM orders o JOIN users u ON u.user_id = o.customer_id WHERE o.order_id = :id'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }
    public static function create(int $customerId, float $total, string $address): int {
        $stmt = Database::pdo()->prepare(
            "INSERT INTO orders (customer_id, total, delivery_address, status) VALUES (:c, :t, :a, 'Pending')"
        );
        $stmt->execute(['c' => $customerId, 't' => $total, 'a' => $address]);
        return (int)Database::pdo()->lastInsertId();
    }
    public static function setStatus(int $id, string $status): void {
        $stmt = Database::pdo()->prepare('UPDATE orders SET status = :s WHERE order_id = :id');
        $stmt->execute(['s' => $status, 'id' => $id]);
    }
    public static function setAddress(int $id, string $address): void {
        $stmt = Database::pdo()->prepare('UPDATE orders SET delivery_address = :a WHERE order_id = :id');
        $stmt->execute(['a' => $address, 'id' => $id]);
    }
    /** total = sum of its lines (kept in sync after every line change). */
    public static function recalculate(int $id): void {
        $stmt = Database::pdo()->prepare(
            'UPDATE orders SET total = (SELECT COALESCE(SUM(quantity * unit_price), 0)
                                        FROM order_items WHERE order_id = :a) WHERE order_id = :b'
        );
        $stmt->execute(['a' => $id, 'b' => $id]);
    }
    public static function delete(int $id): void {
        $stmt = Database::pdo()->prepare('DELETE FROM orders WHERE order_id = :id');
        $stmt->execute(['id' => $id]);
    }
    public static function stats(): array {
        return Database::pdo()->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END), 0)    AS pending,
                    COALESCE(SUM(CASE WHEN status = 'Processing' THEN 1 ELSE 0 END), 0) AS processing,
                    COALESCE(SUM(CASE WHEN status = 'Delivered' THEN 1 ELSE 0 END), 0)  AS delivered,
                    COALESCE(SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END), 0)  AS cancelled,
                    COALESCE(SUM(CASE WHEN status <> 'Cancelled' THEN total ELSE 0 END), 0) AS revenue
             FROM orders"
        )->fetch();
    }
}
