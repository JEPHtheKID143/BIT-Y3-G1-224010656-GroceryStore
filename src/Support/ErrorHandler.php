<?php
namespace App\Support;

use Throwable;

final class ErrorHandler {
    public static function register(): void {
        ini_set('display_errors', '0');   // never leak stack traces to visitors
        ini_set('log_errors', '1');
        set_exception_handler(function (Throwable $e): void {
            Logger::write('error', $e->getMessage(), ['file' => basename($e->getFile()), 'line' => $e->getLine()]);
            if (!headers_sent()) http_response_code(500);
            if (str_starts_with(Url::path(), '/api/')) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'error' => 'Server error']);
                return;
            }
            echo '<h1>Something went wrong</h1><p>Please try again later.</p>';
            // Helpful hint ONLY when you are on your own computer and the database is the problem.
            $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
            if ($local && $e instanceof \PDOException) {
                echo '<p><strong>The database is not ready.</strong> Start MySQL in XAMPP, then open the '
                   . '<a href="' . htmlspecialchars(Url::to('/install.php')) . '">installer</a> '
                   . 'to create the database and the demo products.</p>';
            }
        });
    }
}
