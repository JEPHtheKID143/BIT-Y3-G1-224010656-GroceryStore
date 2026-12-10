<?php
namespace App\Controllers\Api;

use App\Services\CartService;
use App\Support\Csrf;
use App\Support\Request;
use App\Support\Response;

final class CartApiController {
    /** POST /api/cart/add  {product_id, quantity}  (CSRF) */
    public function add(): void {
        if (!Request::isPost()) Response::json(['ok' => false, 'error' => 'POST only'], 405);
        Csrf::requireApi();
        $in  = Request::json();
        $pid = (int)($in['product_id'] ?? 0);
        $qty = (int)($in['quantity'] ?? 1);
        try {
            CartService::add($pid, $qty);
        } catch (\DomainException $e) {
            Response::json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
        Response::json(['ok' => true, 'data' => ['cart_count' => CartService::count()]], 201);
    }
}
