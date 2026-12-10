<?php
declare(strict_types=1);

// PSR-4 style autoloader: App\Models\Product -> src/Models/Product.php
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) return;
    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) require $file;
});

/** url('/products.php') -> correct link even when the site lives in a sub-folder. */
if (!function_exists('url')) {
    function url(string $path): string { return \App\Support\Url::to($path); }
}

if (!function_exists('product_image')) { function product_image(array $product): string { return \App\Support\View::productImage($product); } }
