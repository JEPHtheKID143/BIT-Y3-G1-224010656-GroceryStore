<?php
namespace App\Support;

final class Auth {
    public static function user(): ?array { return $_SESSION['user'] ?? null; }
    public static function check(): bool { return self::user() !== null; }
    public static function id(): int { return (int)(self::user()['id'] ?? 0); }
    public static function isAdmin(): bool { return (self::user()['role'] ?? '') === 'admin'; }

    public static function login(array $row): void {
        session_regenerate_id(true);               // defeats session fixation
        $_SESSION['user'] = [
            'id' => (int)$row['user_id'], 'username' => $row['username'], 'role' => $row['role'],
        ];
    }
    public static function logout(): void {
        unset($_SESSION['user'], $_SESSION['cart'], $_SESSION['_csrf']);
        session_regenerate_id(true);
    }
    public static function requireLogin(): void {
        if (self::check()) return;
        Flash::set('error', 'Please log in to continue.');
        if (Request::method() === 'GET') $_SESSION['_next'] = Url::strip($_SERVER['REQUEST_URI'] ?? '/');
        Response::redirect('/login.php');
    }
    public static function requireAdmin(): void {
        self::requireLogin();
        if (!self::isAdmin()) Response::abort(403, 'errors/403');
    }
    public static function requireAdminApi(): void {
        if (!self::check()) Response::json(['ok' => false, 'error' => 'Login required'], 401);
        if (!self::isAdmin()) Response::json(['ok' => false, 'error' => 'Admin only'], 403);
    }
}
