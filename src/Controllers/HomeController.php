<?php
namespace App\Controllers;

use App\Models\Product;
use App\Support\View;

final class HomeController {
    public function index(): void {
        View::render('home/index', [
            'title'      => 'Fresh groceries, delivered',
            'featured'   => Product::latestInStock(8),
            'categories' => Product::categories(),
        ]);
    }
}
