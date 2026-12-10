<?php
namespace App\Controllers;

use App\Support\Csrf;
use App\Support\Env;
use App\Support\Flash;
use App\Support\Request;
use App\Support\Response;
use App\Support\View;
use PDO;

/**
 * One-click installer: runs database/schema.sql + database/seed.sql from the browser.
 *  - only works from your own computer (localhost)
 *  - refuses to run again once the shop already contains data (so it can never wipe a live shop)
 */
final class InstallController {
    private const ROOT = __DIR__ . '/../../';

    private function guard(): void {
        if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
            Response::abort(403, 'errors/403');
        }
    }

    private static function dbName(): string {
        $name = getenv('DB_NAME') ?: 'grocery_store';
        return preg_match('/^[A-Za-z0-9_]+$/', $name) ? $name : 'grocery_store';
    }

    private static function connect(bool $withDb): PDO {
        $dsn = sprintf('mysql:host=%s;port=%s;%scharset=utf8mb4',
            getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_PORT') ?: '3306',
            $withDb ? 'dbname=' . self::dbName() . ';' : '');
        return new PDO($dsn, getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
    }

    /** @return array{installed:bool,products:int,users:int} */
    private static function status(): array {
        try {
            $pdo = self::connect(true);
            return [
                'installed' => true,
                'products'  => (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
                'users'     => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            ];
        } catch (\PDOException $e) {
            return ['installed' => false, 'products' => 0, 'users' => 0];
        }
    }

    /** Split an .sql file into single statements (comments removed). */
    public static function statements(string $sql): array {
        $sql = preg_replace('/--[^\r\n]*/', '', $sql) ?? $sql;
        $out = [];
        foreach (explode(';', $sql) as $piece) {
            $piece = trim($piece);
            if ($piece !== '') $out[] = $piece;
        }
        return $out;
    }

    public function index(): void {
        $this->guard();
        Env::load(self::ROOT . '.env');
        View::render('install/index', ['title' => 'Install', 'status' => self::status(), 'dbName' => self::dbName()]);
    }

    public function run(): void {
        $this->guard();
        if (!Request::isPost()) Response::redirect('/install.php');
        Csrf::require();
        Env::load(self::ROOT . '.env');

        $st = self::status();
        if ($st['products'] > 0 || $st['users'] > 0) {
            Flash::set('error', 'The shop already has data, so the installer is locked. Nothing was changed.');
            Response::redirect('/install.php');
        }
        try {
            $pdo  = self::connect(false);
            $name = self::dbName();
            foreach (['schema.sql', 'seed.sql'] as $file) {
                $sql = (string)file_get_contents(self::ROOT . 'database/' . $file);
                $sql = str_replace('grocery_store', $name, $sql);
                foreach (self::statements($sql) as $stmt) $pdo->exec($stmt);
            }
        } catch (\Throwable $e) {
            // Shown only because this page is limited to localhost.
            Flash::set('error', 'Install failed: ' . $e->getMessage()
                . '  — Is MySQL started in XAMPP? Are DB_USER / DB_PASS in .env correct?');
            Response::redirect('/install.php');
        }
        Flash::set('success', 'Database installed with demo products. You can log in as admin / Admin@123.');
        Response::redirect('/products.php');
    }
}
