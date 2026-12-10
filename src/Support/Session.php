<?php
namespace App\Support;

final class Session {
    public static function start(): void {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,      // JavaScript cannot read the session cookie
            'samesite' => 'Lax',     // extra CSRF protection
        ]);
        session_name('GROCERYSESSID');
        session_start();
    }
}
