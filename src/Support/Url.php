<?php
namespace App\Support;

/**
 * Makes the app work both at  http://localhost:8000/        (php -S)
 * and in a sub-folder like    http://localhost/BIT-Y3-G1-224010656-GroceryStore/   (XAMPP/Apache).
 * Every link, form action, redirect and asset URL goes through Url::to() / url().
 */
final class Url {
    private static ?string $base = null;

    /** '' when served from the web root, otherwise e.g. '/BIT-Y3-G1-224010656-GroceryStore'. */
    public static function base(): string {
        if (self::$base !== null) return self::$base;
        $script    = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $publicDir = rtrim(dirname($script), '/');              // '' or '/Folder/public'
        $uriPath   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        if ($publicDir === '' || $uriPath === $publicDir || str_starts_with($uriPath, $publicDir . '/')) {
            return self::$base = $publicDir;                    // opened as /Folder/public/...  (or web root)
        }
        // opened as /Folder/...  (the project-root .htaccess rewrote it into public/)
        return self::$base = (string)preg_replace('#/public$#', '', $publicDir);
    }

    /** '/products.php' -> '/Folder/products.php' */
    public static function to(string $path): string {
        return self::base() . $path;
    }

    /** '/Folder/products.php?x=1' -> '/products.php?x=1' (inverse of to()). */
    public static function strip(string $uri): string {
        $base = self::base();
        if ($base !== '' && str_starts_with($uri, $base)) $uri = substr($uri, strlen($base));
        return ($uri === '' || $uri[0] !== '/') ? '/' . ltrim($uri, '/') : $uri;
    }

    /** The route path of the current request, without the base folder. */
    public static function path(): string {
        $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return self::strip($p);
    }
}
