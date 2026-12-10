<?php
namespace App\Support;

/** One-shot messages and "old input" that survive exactly one redirect. */
final class Flash {
    public static function set(string $k, mixed $v): void { $_SESSION['_flash'][$k] = $v; }
    public static function get(string $k, mixed $d = null): mixed {
        $v = $_SESSION['_flash'][$k] ?? $d;
        unset($_SESSION['_flash'][$k]);
        return $v;
    }
    /** Remember submitted fields (never passwords) so the form can be re-filled. */
    public static function setOld(array $in): void {
        unset($in['password'], $in['password_confirm'], $in['_csrf']);
        $_SESSION['_old'] = $in;
    }
    public static function old(string $k, string $d = ''): string {
        $v = $_SESSION['_old'][$k] ?? $d;
        return is_scalar($v) ? (string)$v : $d;
    }
    public static function clearOld(): void { unset($_SESSION['_old']); }
}
