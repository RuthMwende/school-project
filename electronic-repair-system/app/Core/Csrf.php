<?php
declare(strict_types=1);

namespace App\Core;

/**
 * CSRF (Cross-Site Request Forgery) protection.
 *
 * Each session gets a random secret token. Every form that changes data contains
 * it in a hidden field (csrf_field()). On every POST the router compares the
 * submitted token with the one in the session. A malicious website cannot read
 * the token, so it cannot forge a valid request on behalf of a logged-in user.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verify(?string $token): bool
    {
        return is_string($token) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
    }
}
