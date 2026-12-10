<?php
namespace App\Controllers\Api;

use App\Controllers\DashboardController;
use App\Support\Auth;
use App\Support\Response;

final class DashboardApiController {
    /** GET /api/dashboard  (admin only) */
    public function index(): void {
        Auth::requireAdminApi();
        $s = DashboardController::stats();
        Response::json(['ok' => true, 'data' => [
            'products' => (int)$s['products']['total'], 'out_of_stock' => (int)$s['products']['out_of_stock'],
            'low_stock' => (int)$s['products']['low_stock'], 'orders' => (int)$s['orders']['total'],
            'pending' => (int)$s['orders']['pending'], 'revenue' => (float)$s['orders']['revenue'],
            'users' => (int)$s['users'],
        ]]);
    }
}
