<?php
namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;

/**
 * Server-side validation. Every method returns [cleanData, errors[]].
 * Browser validation is only a convenience; this is the real gate.
 */
final class Validator {

    private static function passwordErrors(string $pw): ?string {
        if (mb_strlen($pw) < 8)              return 'Password must be at least 8 characters.';
        if (!preg_match('/[A-Za-z]/', $pw))  return 'Password must contain a letter.';
        if (!preg_match('/\d/', $pw))        return 'Password must contain a digit.';
        return null;
    }

    public static function registration(array $in): array {
        $d = [
            'username' => trim((string)($in['username'] ?? '')),
            'email'    => mb_strtolower(trim((string)($in['email'] ?? ''))),
            'password' => (string)($in['password'] ?? ''),
        ];
        $confirm = (string)($in['password_confirm'] ?? '');
        $e = [];
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $d['username']))
            $e['username'] = 'Username must be 3-30 letters, digits or underscores.';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 120)
            $e['email'] = 'Enter a valid email address.';
        if ($msg = self::passwordErrors($d['password'])) $e['password'] = $msg;
        elseif ($d['password'] !== $confirm)              $e['password_confirm'] = 'Passwords do not match.';
        if (!isset($e['username']) && User::usernameTaken($d['username'])) $e['username'] = 'That username is already taken.';
        if (!isset($e['email'])    && User::emailTaken($d['email']))       $e['email']    = 'That email is already registered.';
        return [$d, $e];
    }

    /** Admin create/edit user. On edit ($id>0) the password is optional. */
    public static function user(array $in, int $id = 0): array {
        $d = [
            'username' => trim((string)($in['username'] ?? '')),
            'email'    => mb_strtolower(trim((string)($in['email'] ?? ''))),
            'role'     => (string)($in['role'] ?? 'customer'),
            'password' => (string)($in['password'] ?? ''),
        ];
        $e = [];
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $d['username']))
            $e['username'] = 'Username must be 3-30 letters, digits or underscores.';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 120)
            $e['email'] = 'Enter a valid email address.';
        if (!in_array($d['role'], User::ROLES, true)) $e['role'] = 'Choose a valid role.';
        if ($id === 0 || $d['password'] !== '') {
            if ($msg = self::passwordErrors($d['password'])) $e['password'] = $msg;
        }
        if (!isset($e['username']) && User::usernameTaken($d['username'], $id)) $e['username'] = 'That username is already taken.';
        if (!isset($e['email'])    && User::emailTaken($d['email'], $id))       $e['email']    = 'That email is already registered.';
        return [$d, $e];
    }

    public static function product(array $in): array {
        $price = str_replace(',', '', trim((string)($in['price'] ?? '')));
        $stock = trim((string)($in['stock'] ?? ''));
        $d = [
            'name'     => trim((string)($in['name'] ?? '')),
            'category' => trim((string)($in['category'] ?? '')),
            'price'    => is_numeric($price) ? round((float)$price, 2) : 0.0,
            'stock'    => ctype_digit($stock) ? (int)$stock : -1,
            'unit'     => (string)($in['unit'] ?? ''),
        ];
        $e = [];
        if (mb_strlen($d['name']) < 2 || mb_strlen($d['name']) > 120) $e['name'] = 'Name must be 2-120 characters.';
        if (mb_strlen($d['category']) < 2 || mb_strlen($d['category']) > 60) $e['category'] = 'Category must be 2-60 characters.';
        if (!is_numeric($price) || $d['price'] <= 0 || $d['price'] > 10000000) $e['price'] = 'Price must be a number greater than 0.';
        if ($d['stock'] < 0 || $d['stock'] > 1000000) $e['stock'] = 'Stock must be a whole number (0 or more).';
        if (!in_array($d['unit'], Product::UNITS, true)) $e['unit'] = 'Choose a valid unit.';
        return [$d, $e];
    }

    public static function address(string $address): ?string {
        $address = trim($address);
        $len = mb_strlen($address);
        if ($len < 10 || $len > 255) return 'Delivery address must be 10-255 characters.';
        return null;
    }

    public static function status(string $status): bool {
        return in_array($status, Order::STATUSES, true);
    }
}
