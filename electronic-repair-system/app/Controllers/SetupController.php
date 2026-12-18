<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\HttpException;
use App\Core\ValidationException;
use App\Models\Setting;
use App\Services\DemoDataSeeder;
use App\Services\UserService;
use Throwable;

/**
 * First-time setup wizard.
 *
 * Creates the first administrator account securely (password typed by the
 * owner and stored only as a hash), so no default password ever exists.
 * The wizard is available ONLY while the users table is empty; afterwards it
 * returns 404, so it cannot be used to take over an installed system.
 */
final class SetupController extends Controller
{
    /** 'no_connection' | 'no_tables' | 'no_admin' | 'done' */
    private function state(?string &$error = null): string
    {
        try {
            DB::pdo();
        } catch (Throwable $e) {
            $error = $e->getMessage();
            return 'no_connection';
        }
        try {
            $users = (int) DB::value('SELECT COUNT(*) FROM users');
        } catch (Throwable) {
            return 'no_tables';
        }
        return $users === 0 ? 'no_admin' : 'done';
    }

    public function show(): void
    {
        $error = null;
        $state = $this->state($error);
        if ($state === 'done') {
            throw new HttpException(404, 'Setup has already been completed. Log in instead.');
        }
        $this->view('setup/index', [
            'title' => 'First-time setup',
            'state' => $state,
            'dbError' => config('app')['debug'] ? $error : null,
            'db' => require BASE_PATH . '/config/database.php',
        ], 'layouts/guest');
    }

    /** Create the tables from database/schema.sql and the lookup data from database/seed.sql. */
    public function install(): void
    {
        if ($this->state() !== 'no_tables') {
            throw new HttpException(404, 'The database is already installed.');
        }
        foreach (['schema.sql', 'seed.sql'] as $file) {
            foreach (self::splitSql((string) file_get_contents(BASE_PATH . "/database/$file")) as $statement) {
                DB::pdo()->exec($statement);
            }
        }
        flash_success('Database tables installed. Now create the administrator account.');
        redirect('setup');
    }

    public function store(): void
    {
        if ($this->state() !== 'no_admin') {
            throw new HttpException(404, 'Setup has already been completed.');
        }
        $data = $this->validate([
            'business_name' => 'required|max:100',
            'full_name'     => 'required|max:100',
            'username'      => 'required|min:3|max:50|alpha_dash',
            'email'         => 'nullable|email|max:120',
            'phone'         => 'nullable|phone',
            'password'      => 'required|max:72',
            'demo_data'     => 'bool',
        ]);
        try {
            UserService::checkPassword($data['password'], $_POST['password_confirmation'] ?? '');
            // One transaction: if loading demo data fails, no half-finished setup is left behind.
            DB::transaction(function () use ($data) {
                $adminId = UserService::create($data + ['role' => 'admin'], null);
                Setting::set('business_name', $data['business_name']);
                if ($data['demo_data']) {
                    DemoDataSeeder::run($adminId, $data['password']);
                }
            });
        } catch (ValidationException $e) {
            $this->failBack($e, 'setup');
        }
        Auth::attempt($data['username'], $data['password']);
        flash_success('Setup complete. Welcome to ' . config('app')['name'] . '!' . ($data['demo_data'] ? ' Demo data was loaded.' : ''));
        redirect('dashboard');
    }

    /** Split an SQL file into statements (comments removed). Our SQL files contain no ";" inside statements. */
    public static function splitSql(string $sql): array
    {
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        return array_values(array_filter(array_map('trim', preg_split('/;\s*(\r?\n|$)/', $sql)), fn ($s) => $s !== ''));
    }
}
