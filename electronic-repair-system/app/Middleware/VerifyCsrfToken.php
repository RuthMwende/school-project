<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\HttpException;

/**
 * Runs before every POST request. Rejects the request (HTTP 400 "Form expired") if the
 * hidden _token field does not match the user's session token.
 */
final class VerifyCsrfToken
{
    public static function handle(): void
    {
        if (!Csrf::verify($_POST['_token'] ?? null)) {
            throw new HttpException(400, 'Your form expired or was not submitted from this system. Go back, refresh the page and try again.');
        }
    }
}
