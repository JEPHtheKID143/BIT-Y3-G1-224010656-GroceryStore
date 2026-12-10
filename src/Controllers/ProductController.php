<?php
namespace App\Controllers;

use App\Models\Product;
use App\Services\Validator;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\Request;
use App\Support\Response;
use App\Support\View;

final class ProductController {
    public function index(): void {
        $q = Request::str('q', $_GET);
        $c = Request::str('category', $_GET);
        View::render('products/index', [
            'title'      => 'Products',
            'products'   => Product::all($q, $c),
            'categories' => Product::categories(),
            'q' => $q, 'category' => $c,
        ]);
    }

    public function show(): void {
        $p = Product::find(Request::int('id', $_GET));
        if (!$p) Response::abort(404, 'errors/404');
        View::render('products/show', ['title' => $p['name'], 'product' => $p]);
    }

    public function form(): void {
        Auth::requireAdmin();
        $id = Request::int('id', $_GET);
        $p  = $id ? Product::find($id) : null;
        if ($id && !$p) Response::abort(404, 'errors/404');
        View::render('products/form', [
            'title' => $p ? 'Edit product' : 'New product', 'product' => $p,
        ]);
    }

    public function save(): void {
        if (!Request::isPost()) Response::redirect('/products.php');
        Auth::requireAdmin();
        Csrf::require();
        $id = Request::int('id');
        [$data, $errors] = Validator::product($_POST);
        $existing = $id ? Product::find($id) : null;
        if ($id && !$existing) Response::abort(404, 'errors/404');
        $imagePath = $existing['image_path'] ?? null;
        if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['image'];
            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 3 * 1024 * 1024) {
                $errors['image'] = 'Image upload failed or exceeds the 3 MB limit.';
            } else {
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                $imageInfo = @getimagesize($file['tmp_name']);
                $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!$imageInfo || !isset($extensions[$mime])) {
                    $errors['image'] = 'Choose a JPG, PNG or WEBP image.';
                } else {
                    $dir = dirname(__DIR__, 2) . '/public/uploads/products';
                    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) $errors['image'] = 'Upload folder could not be created.';
                    else {
                        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
                        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) $errors['image'] = 'Could not save the uploaded image.';
                        else $imagePath = 'uploads/products/' . $filename;
                    }
                }
            }
        }
        $data['image_path'] = $imagePath;
        if ($errors) {
            Flash::set('errors', array_values($errors));
            Flash::setOld($_POST);
            Response::redirect($id ? "/product-form.php?id={$id}" : '/product-form.php');
        }
        if ($id) {
            Product::update($id, $data);
            Flash::set('success', 'Product updated.');
        } else {
            Product::create($data);
            Flash::set('success', 'Product created.');
        }
        Response::redirect('/products.php');
    }

    public function delete(): void {
        if (!Request::isPost()) Response::redirect('/products.php');
        Auth::requireAdmin();
        Csrf::require();
        try {
            Product::delete(Request::int('id'));
            Flash::set('success', 'Product deleted.');
        } catch (\PDOException $e) {
            // Foreign key RESTRICT: the product appears in past orders.
            Flash::set('error', 'This product is part of existing orders and cannot be deleted. Set its stock to 0 instead.');
        }
        Response::redirect('/products.php');
    }
}
