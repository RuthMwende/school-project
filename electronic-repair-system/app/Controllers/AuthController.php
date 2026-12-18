<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Session;
use Throwable;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('dashboard');
        }
        // First run: no administrator yet -> go to the setup wizard.
        try {
            if ((int) DB::value('SELECT COUNT(*) FROM users') === 0) {
                redirect('setup');
            }
        } catch (Throwable) {
            redirect('setup');   // tables not installed yet
        }
        $this->view('auth/login', ['title' => 'Log in'], 'layouts/guest');
    }

    public function login(): void
    {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            Session::flash('old', ['username' => $username]);
            flash_error('Enter your username and password.');
            redirect('login');
        }

        $error = Auth::attempt($username, $password);
        if ($error !== null) {
            Session::flash('old', ['username' => $username]);
            flash_error($error);
            redirect('login');
        }

        $intended = Session::get('intended_url');
        Session::forget('intended_url');
        flash_success('Welcome back, ' . Auth::user()['full_name'] . '.');
        // Only follow a remembered URL that belongs to this site.
        if (is_string($intended) && str_starts_with($intended, base_url() . '/') && !str_contains($intended, '//', 1)) {
            redirect($intended);
        }
        redirect('dashboard');
    }

    public function logout(): void
    {
        Auth::logout();
        Session::start();
        flash_success('You have been logged out.');
        redirect('login');
    }
}
