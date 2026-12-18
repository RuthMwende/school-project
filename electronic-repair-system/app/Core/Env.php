<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal .env reader. Each line "KEY=value" becomes available through env('KEY').
 * Keeping secrets in .env (outside the public folder, and git-ignored) means
 * database passwords are never written into source code.
 */
final class Env
{
    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return; // falls back to defaults in config files
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
                $value = substr($value, 1, -1);
            }
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
            }
        }
    }
}
