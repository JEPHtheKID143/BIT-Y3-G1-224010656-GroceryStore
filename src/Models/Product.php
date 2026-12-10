<?php
namespace App\Models;

use App\Config\Database;

final class Product {
    public const UNITS = ['kg', 'g', 'litre', 'piece', 'pack', 'dozen', 'bunch'];

    public static function all(string $search = '', string $category = ''): array {
        $sql = 'SELECT product_id, name, category, price, stock, unit, image_path FROM products WHERE 1=1';
        $p = [];
        if ($search !== '') {
            $sql .= ' AND (name LIKE :s1 OR category LIKE :s2)';
            $p['s1'] = $p['s2'] = "%{$search}%";
        }
        if ($category !== '') {
            $sql .= ' AND category = :cat';
            $p['cat'] = $category;
        }
        $stmt = Database::pdo()->prepare($sql . ' ORDER BY category, name');
        $stmt->execute($p);
        return $stmt->fetchAll();
    }
    public static function latestInStock(int $limit = 8): array {
        $limit = max(1, min($limit, 50));   // integer, safe to inline
        return Database::pdo()->query(
            "SELECT product_id, name, category, price, stock, unit, image_path FROM products
             WHERE stock > 0 ORDER BY product_id DESC LIMIT {$limit}"
        )->fetchAll();
    }
    public static function categories(): array {
        return Database::pdo()->query('SELECT DISTINCT category FROM products ORDER BY category')
            ->fetchAll(\PDO::FETCH_COLUMN);
    }
    public static function find(int $id): ?array {
        $stmt = Database::pdo()->prepare('SELECT * FROM products WHERE product_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }
    /** @return array<int,array> products keyed by id */
    public static function findMany(array $ids): array {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) return [];
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::pdo()->prepare("SELECT * FROM products WHERE product_id IN ($in)");
        $stmt->execute($ids);
        $out = [];
        foreach ($stmt->fetchAll() as $row) $out[(int)$row['product_id']] = $row;
        return $out;
    }
    public static function create(array $d): int {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO products (name, category, price, stock, unit, image_path) VALUES (:name, :category, :price, :stock, :unit, :image_path)'
        );
        $stmt->execute($d);
        return (int)Database::pdo()->lastInsertId();
    }
    public static function update(int $id, array $d): void {
        $stmt = Database::pdo()->prepare(
            'UPDATE products SET name = :name, category = :category, price = :price, stock = :stock, unit = :unit, image_path = :image_path
             WHERE product_id = :id'
        );
        $stmt->execute($d + ['id' => $id]);
    }
    public static function delete(int $id): void {
        $stmt = Database::pdo()->prepare('DELETE FROM products WHERE product_id = :id');
        $stmt->execute(['id' => $id]);
    }
    /** Atomic: only succeeds if enough stock is left (no overselling). */
    public static function takeStock(int $id, int $qty): bool {
        $stmt = Database::pdo()->prepare(
            'UPDATE products SET stock = stock - :q1 WHERE product_id = :id AND stock >= :q2'
        );
        $stmt->execute(['q1' => $qty, 'q2' => $qty, 'id' => $id]);
        return $stmt->rowCount() === 1;
    }
    public static function returnStock(int $id, int $qty): void {
        $stmt = Database::pdo()->prepare('UPDATE products SET stock = stock + :q WHERE product_id = :id');
        $stmt->execute(['q' => $qty, 'id' => $id]);
    }
    public static function stats(): array {
        return Database::pdo()->query(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END), 0) AS out_of_stock,
                    COALESCE(SUM(CASE WHEN stock > 0 AND stock < 10 THEN 1 ELSE 0 END), 0) AS low_stock
             FROM products'
        )->fetch();
    }
    public static function lowStock(): array {
        return Database::pdo()->query(
            'SELECT product_id, name, stock, unit FROM products WHERE stock < 10 ORDER BY stock, name'
        )->fetchAll();
    }
}
