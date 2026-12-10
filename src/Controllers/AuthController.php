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

final class AuthController {
    public function loginForm(): void {
        if (Auth::check()) Response::redirect('/');
        View::render('auth/login', ['title' => 'Log in']);
    }

    public function login(): void {
        if (!Request::isPost()) Response::redirect('/login.php');
        Csrf::require();
        $login = Request::str('login');
        $pw    = (string)($_POST['password'] ?? '');
        $user  = $login !== '' ? User::findByLogin($login) : null;

        // Same message for "no such user" and "wrong password" (no user enumeration).
        if (!$user || !password_verify($pw, $user['password_hash'])) {
            Flash::set('error', 'Invalid username or password.');
            Flash::setOld(['login' => $login]);
            Response::redirect('/login.php');
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            // upgrade old hashes transparently
            User::update((int)$user['user_id'], $user['username'], $user['email'], $user['role'], $pw);
        }
        $next = $_SESSION['_next'] ?? '/';
        unset($_SESSION['_next']);
        Auth::login($user);
        Flash::set('success', 'Welcome back, ' . $user['username'] . '!');
        Response::redirect(is_string($next) ? $next : '/');
    }

    public function logout(): void {
        if (!Request::isPost()) Response::redirect('/');
        Csrf::require();
        Auth::logout();
        Flash::set('success', 'You have been logged out.');
        Response::redirect('/');
    }

    public function registerForm(): void {
        if (Auth::check()) Response::redirect('/');
        View::render('auth/register', ['title' => 'Create account']);
    }

    public function register(): void {
        if (!Request::isPost()) Response::redirect('/register.php');
        Csrf::require();
        [$data, $errors] = Validator::registration($_POST);
        if ($errors) {
            Flash::set('errors', array_values($errors));
            Flash::setOld($_POST);
            Response::redirect('/register.php');
        }
        // Public registration can ONLY create customers (role is never read from the form).
        $id = User::create($data['username'], $data['email'], $data['password'], 'customer');
        Auth::login(User::find($id));
        Flash::set('success', 'Account created. Welcome, ' . $data['username'] . '!');
        Response::redirect('/');
    }
}
