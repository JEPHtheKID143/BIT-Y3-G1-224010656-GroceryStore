<?php
namespace App\Models;

use App\Config\Database;

final class User {
    public const ROLES = ['customer', 'admin'];

    public static function all(string $search = ''): array {
        $sql = 'SELECT user_id, username, email, role, created_at FROM users WHERE 1=1';
        $p = [];
        if ($search !== '') {
            $sql .= ' AND (username LIKE :s1 OR email LIKE :s2)';
            $p['s1'] = $p['s2'] = "%{$search}%";
        }
        $stmt = Database::pdo()->prepare($sql . ' ORDER BY user_id');
        $stmt->execute($p);
        return $stmt->fetchAll();
    }
    public static function find(int $id): ?array {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE user_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }
    /** Login accepts either username or email. */
    public static function findByLogin(string $login): ?array {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE username = :a OR email = :b LIMIT 1');
        $stmt->execute(['a' => $login, 'b' => $login]);
        return $stmt->fetch() ?: null;
    }
    public static function usernameTaken(string $username, int $exceptId = 0): bool {
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM users WHERE username = :u AND user_id <> :id');
        $stmt->execute(['u' => $username, 'id' => $exceptId]);
        return (int)$stmt->fetchColumn() > 0;
    }
    public static function emailTaken(string $email, int $exceptId = 0): bool {
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM users WHERE email = :e AND user_id <> :id');
        $stmt->execute(['e' => $email, 'id' => $exceptId]);
        return (int)$stmt->fetchColumn() > 0;
    }
    public static function create(string $username, string $email, string $plainPassword, string $role = 'customer'): int {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO users (username, email, password_hash, role) VALUES (:u, :e, :h, :r)'
        );
        $stmt->execute([
            'u' => $username, 'e' => $email,
            'h' => password_hash($plainPassword, PASSWORD_DEFAULT),
            'r' => $role,
        ]);
        return (int)Database::pdo()->lastInsertId();
    }
    public static function update(int $id, string $username, string $email, string $role, ?string $newPassword): void {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('UPDATE users SET username = :u, email = :e, role = :r WHERE user_id = :id');
        $stmt->execute(['u' => $username, 'e' => $email, 'r' => $role, 'id' => $id]);
        if ($newPassword !== null && $newPassword !== '') {
            $stmt = $pdo->prepare('UPDATE users SET password_hash = :h WHERE user_id = :id');
            $stmt->execute(['h' => password_hash($newPassword, PASSWORD_DEFAULT), 'id' => $id]);
        }
    }
    public static function delete(int $id): void {
        $stmt = Database::pdo()->prepare('DELETE FROM users WHERE user_id = :id');
        $stmt->execute(['id' => $id]);
    }
    public static function countAll(): int {
        return (int)Database::pdo()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }
}
