<?php
namespace App\Controllers;

use App\Models\User;
use App\Services\Validator;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\Request;
use App\Support\Response;
use App\Support\View;

final class UserController {
    public function index(): void {
        Auth::requireAdmin();
        $q = Request::str('q', $_GET);
        View::render('users/index', ['title' => 'Users', 'users' => User::all($q), 'q' => $q]);
    }

    public function form(): void {
        Auth::requireAdmin();
        $id = Request::int('id', $_GET);
        $u  = $id ? User::find($id) : null;
        if ($id && !$u) Response::abort(404, 'errors/404');
        View::render('users/form', ['title' => $u ? 'Edit user' : 'New user', 'user' => $u]);
    }

    public function save(): void {
        if (!Request::isPost()) Response::redirect('/users.php');
        Auth::requireAdmin(); Csrf::require();
        $id = Request::int('id');
        [$data, $errors] = Validator::user($_POST, $id);
        // An admin may not remove their own admin rights (avoids locking everyone out).
        if ($id === Auth::id() && $data['role'] !== 'admin') $errors['role'] = 'You cannot remove your own admin role.';
        if ($errors) {
            Flash::set('errors', array_values($errors));
            Flash::setOld($_POST);
            Response::redirect($id ? "/user-form.php?id={$id}" : '/user-form.php');
        }
        if ($id) {
            if (!User::find($id)) Response::abort(404, 'errors/404');
            User::update($id, $data['username'], $data['email'], $data['role'], $data['password']);
            if ($id === Auth::id()) $_SESSION['user']['username'] = $data['username'];
            Flash::set('success', 'User updated.');
        } else {
            User::create($data['username'], $data['email'], $data['password'], $data['role']);
            Flash::set('success', 'User created.');
        }
        Response::redirect('/users.php');
    }

    public function delete(): void {
        if (!Request::isPost()) Response::redirect('/users.php');
        Auth::requireAdmin(); Csrf::require();
        $id = Request::int('id');
        if ($id === Auth::id()) {
            Flash::set('error', 'You cannot delete your own account.');
        } else {
            try { User::delete($id); Flash::set('success', 'User deleted.'); }
            catch (\PDOException $e) { Flash::set('error', 'This user has orders and cannot be deleted.'); }
        }
        Response::redirect('/users.php');
    }
}
