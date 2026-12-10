<?php
namespace App\Support;

final class Request {
    public static function method(): string { return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'); }
    public static function isPost(): bool { return self::method() === 'POST'; }

    public static function str(string $key, ?array $src = null): string {
        $src ??= $_POST;
        $v = $src[$key] ?? '';
        return is_string($v) ? trim($v) : '';
    }
    public static function int(string $key, ?array $src = null): int {
        $src ??= $_POST;
        return (int)($src[$key] ?? 0);
    }
    /** Decoded JSON body (for fetch/AJAX); falls back to $_POST. */
    public static function json(): array {
        $raw = file_get_contents('php://input') ?: '';
        $data = json_decode($raw, true);
        return is_array($data) ? $data : $_POST;
    }
}
