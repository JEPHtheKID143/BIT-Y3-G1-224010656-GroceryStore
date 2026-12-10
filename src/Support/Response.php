<?php
namespace App\Support;

final class Response {
    public static function json(array $payload, int $status = 200): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
    /** Post/Redirect/Get helper. Only local paths are allowed (no open redirects). */
    public static function redirect(string $to): never {
        if (!str_starts_with($to, '/') || str_starts_with($to, '//')) $to = '/';
        header('Location: ' . Url::to($to), true, 303);
        exit;
    }
    public static function back(string $fallback = '/'): never {
        $ref = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH);
        $q   = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_QUERY);
        self::redirect(is_string($ref) && $ref !== '' ? Url::strip($ref . ($q ? '?' . $q : '')) : $fallback);
    }
    public static function abort(int $code, string $template): never {
        http_response_code($code);
        View::render($template, ['title' => 'Error ' . $code]);
        exit;
    }
}
