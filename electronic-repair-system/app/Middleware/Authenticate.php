<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Session;

/**
 * Runs before every protected page. A visitor who is not logged in is sent
 * to the login page; the page they wanted is remembered so they return to it.
 */
final class Authenticate
{
    public static function handle(): void
    {
        if (Auth::check()) {
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            Session::set('intended_url', $_SERVER['REQUEST_URI'] ?? null);
        }
        redirect('login');
    }
}
