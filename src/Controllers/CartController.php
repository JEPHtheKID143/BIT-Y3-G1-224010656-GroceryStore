<?php
namespace App\Controllers;

use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\Validator;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\Request;
use App\Support\Response;
use App\Support\View;

final class CartController {
    public function index(): void {
        View::render('cart/index', ['title' => 'Your cart', 'cart' => CartService::detailed()]);
    }

    public function add(): void {
        if (!Request::isPost()) Response::redirect('/products.php');
        Csrf::require();
        try {
            CartService::add(Request::int('product_id'), max(1, Request::int('quantity') ?: 1));
            Flash::set('success', 'Added to your cart.');
        } catch (\DomainException $e) {
            Flash::set('error', $e->getMessage());
        }
        Response::back('/products.php');
    }

    public function update(): void {
        if (!Request::isPost()) Response::redirect('/cart.php');
        Csrf::require();
        try {
            CartService::set(Request::int('product_id'), Request::int('quantity'));
            Flash::set('success', 'Cart updated.');
        } catch (\DomainException $e) {
            Flash::set('error', $e->getMessage());
        }
        Response::redirect('/cart.php');
    }

    public function remove(): void {
        if (!Request::isPost()) Response::redirect('/cart.php');
        Csrf::require();
        CartService::remove(Request::int('product_id'));
        Flash::set('success', 'Item removed.');
        Response::redirect('/cart.php');
    }

    public function checkoutForm(): void {
        Auth::requireLogin();
        $cart = CartService::detailed();
        if (!$cart['lines']) {
            Flash::set('error', 'Your cart is empty.');
            Response::redirect('/products.php');
        }
        View::render('cart/checkout', ['title' => 'Checkout', 'cart' => $cart]);
    }

    public function place(): void {
        if (!Request::isPost()) Response::redirect('/checkout.php');
        Auth::requireLogin();
        Csrf::require();
        $address = Request::str('delivery_address');
        if ($err = Validator::address($address)) {
            Flash::set('errors', [$err]);
            Flash::setOld($_POST);
            Response::redirect('/checkout.php');
        }
        try {
            $orderId = OrderService::place(Auth::id(), CartService::items(), $address);
        } catch (\DomainException $e) {
            Flash::set('error', $e->getMessage());
            Response::redirect('/cart.php');
        }
        CartService::clear();
        Flash::set('success', "Order #{$orderId} placed. Thank you!");
        Response::redirect('/order-show.php?id=' . $orderId);
    }
}
