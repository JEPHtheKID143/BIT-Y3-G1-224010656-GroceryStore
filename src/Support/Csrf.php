<?php
namespace App\Support;

final class Csrf {
    public static function token(): string {
        if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['_csrf'];
    }
    public static function check(?string $token): bool {
        return is_string($token) && $token !== '' && hash_equals($_SESSION['_csrf'] ?? '', $token);
    }
    /** Form posts: hidden field _csrf. Fetch/AJAX: header X-CSRF-Token. */
    public static function require(): void {
        $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!self::check(is_string($sent) ? $sent : null)) {
            Response::abort(419, 'errors/419');
        }
    }
    public static function requireApi(): void {
        if (!self::check($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            Response::json(['ok' => false, 'error' => 'Invalid CSRF token'], 419);
        }
    }
    public static function field(): string {
        return '<input type="hidden" name="_csrf" value="' . View::e(self::token()) . '">';
    }
}
