<?php
namespace App\Support;

/** Reads KEY=VALUE lines from .env (optional) into the environment. */
final class Env {
    public static function load(string $file): void {
        if (!is_file($file)) return;
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
            [$k, $v] = array_map('trim', explode('=', $line, 2));
            if (getenv($k) === false) putenv($k . '=' . trim($v, "\"'"));
        }
    }
}
