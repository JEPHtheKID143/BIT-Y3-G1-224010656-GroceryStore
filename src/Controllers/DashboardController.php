<?php
namespace App\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Auth;
use App\Support\View;

final class DashboardController {
    public static function stats(): array {
        return ['products' => Product::stats(), 'orders' => Order::stats(), 'users' => User::countAll()];
    }
    public function index(): void {
        Auth::requireAdmin();
        View::render('dashboard/index', ['title' => 'Dashboard', 'stats' => self::stats(), 'low' => Product::lowStock()]);
    }
}
