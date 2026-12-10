<?php
namespace App\Controllers\Api;

use App\Models\Product;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Request;
use App\Support\Response;

final class ProductApiController {
    /** GET /api/products?q=&category=  (public, powers the live search) */
    public function index(): void {
        $rows = Product::all(Request::str('q', $_GET), Request::str('category', $_GET));
        Response::json(['ok' => true, 'data' => ['products' => $rows]]);
    }

    /** POST /api/products/delete  {id}  (admin + CSRF) */
    public function delete(): void {
        if (!Request::isPost()) Response::json(['ok' => false, 'error' => 'POST only'], 405);
        Auth::requireAdminApi();
        Csrf::requireApi();
        $id = (int)(Request::json()['id'] ?? 0);
        if ($id <= 0) Response::json(['ok' => false, 'error' => 'Invalid id'], 422);
        try {
            Product::delete($id);
        } catch (\PDOException $e) {
            Response::json(['ok' => false, 'error' => 'Product is part of existing orders; set stock to 0 instead.'], 409);
        }
        Response::json(['ok' => true, 'data' => ['id' => $id]]);
    }
}
