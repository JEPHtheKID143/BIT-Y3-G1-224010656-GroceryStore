<?php
declare(strict_types=1);

/* PHP built-in server: let real files (css/js) pass through untouched. */
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $file = realpath(__DIR__ . $path);
    if ($file !== false && is_file($file) && str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR)
        && basename($file) !== 'index.php') {
        return false;
    }
}

require __DIR__ . '/../src/Support/autoload.php';

use App\Support\{Env, ErrorHandler, Security, Session, Response, Url, View};
use App\Controllers\{HomeController, AuthController, ProductController, CartController,
                     OrderController, UserController, DashboardController, InstallController};
use App\Controllers\Api\{ProductApiController, CartApiController, DashboardApiController};

Env::load(dirname(__DIR__) . '/.env');
ErrorHandler::register();
Security::headers();
Session::start();

/* Route table: path => [Controller, method]. POST-only actions check the verb themselves. */
$routes = [
    '/'                       => [HomeController::class, 'index'],
    // catalogue
    '/products.php'           => [ProductController::class, 'index'],
    '/product-show.php'       => [ProductController::class, 'show'],
    '/product-form.php'       => [ProductController::class, 'form'],
    '/product-save.php'       => [ProductController::class, 'save'],
    '/product-delete.php'     => [ProductController::class, 'delete'],
    // cart + checkout
    '/cart.php'               => [CartController::class, 'index'],
    '/cart-add.php'           => [CartController::class, 'add'],
    '/cart-update.php'        => [CartController::class, 'update'],
    '/cart-remove.php'        => [CartController::class, 'remove'],
    '/checkout.php'           => [CartController::class, 'checkoutForm'],
    '/checkout-place.php'     => [CartController::class, 'place'],
    // orders + order lines
    '/orders.php'             => [OrderController::class, 'index'],
    '/order-show.php'         => [OrderController::class, 'show'],
    '/order-receipt.php'      => [OrderController::class, 'receipt'],
    '/order-status.php'       => [OrderController::class, 'status'],
    '/order-cancel.php'       => [OrderController::class, 'cancel'],
    '/order-delete.php'       => [OrderController::class, 'delete'],
    '/order-address.php'      => [OrderController::class, 'address'],
    '/order-item-update.php'  => [OrderController::class, 'itemUpdate'],
    '/order-item-remove.php'  => [OrderController::class, 'itemRemove'],
    '/order-item-add.php'     => [OrderController::class, 'itemAdd'],
    // accounts
    '/register.php'           => [AuthController::class, 'registerForm'],
    '/process-registration.php' => [AuthController::class, 'register'],
    '/login.php'              => [AuthController::class, 'loginForm'],
    '/process-login.php'      => [AuthController::class, 'login'],
    '/logout.php'             => [AuthController::class, 'logout'],
    // admin
    '/users.php'              => [UserController::class, 'index'],
    '/user-form.php'          => [UserController::class, 'form'],
    '/user-save.php'          => [UserController::class, 'save'],
    '/user-delete.php'        => [UserController::class, 'delete'],
    '/dashboard.php'          => [DashboardController::class, 'index'],
    // one-click database installer (localhost only, locked after install)
    '/install.php'            => [InstallController::class, 'index'],
    '/install-run.php'        => [InstallController::class, 'run'],
    // JSON API
    '/api/products'           => [ProductApiController::class, 'index'],
    '/api/products/delete'    => [ProductApiController::class, 'delete'],
    '/api/cart/add'           => [CartApiController::class, 'add'],
    '/api/dashboard'          => [DashboardApiController::class, 'index'],
];

$path = Url::path();   // route path without the sub-folder (if any)

if (!isset($routes[$path])) {
    if (str_starts_with($path, '/api/')) Response::json(['ok' => false, 'error' => 'Not found'], 404);
    Response::abort(404, 'errors/404');
}
[$class, $method] = $routes[$path];
(new $class())->$method();
