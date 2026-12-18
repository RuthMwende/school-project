<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\AuditLog;

/**
 * Authentication (who are you?) and authorisation (what may you do?).
 *
 * Only the user's id is kept in the session. The user row is re-read from the
 * database on every request, so if an administrator deactivates an account or
 * changes a role, it takes effect immediately, even for someone already logged in.
 */
final class Auth
{
    private static ?array $user = null;
    private static ?array $permissions = null;

    /**
     * Try to log in. Returns null on success, or an error message.
     * Blocks the username for a while after too many failed attempts (brute-force protection).
     */
    public static function attempt(string $username, string $password): ?string
    {
        $cfg = config('app');
        $failures = (int) DB::value(
            "SELECT COUNT(*) FROM audit_logs
              WHERE action = 'login_failed' AND description = ?
                AND created_at > (NOW() - INTERVAL ? MINUTE)",
            ["Failed login for [$username]", $cfg['login_lockout_minutes']]
        );
        if ($failures >= $cfg['login_max_attempts']) {
            return "Too many failed attempts. Try again in {$cfg['login_lockout_minutes']} minutes.";
        }

        $user = DB::one(
            'SELECT u.*, r.slug AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.username = ?',
            [$username]
        );

        // password_verify() compares the typed password with the stored bcrypt/argon hash.
        if (!$user || !password_verify($password, $user['password_hash'])) {
            AuditLog::record('login_failed', "Failed login for [$username]", null, null, null);
            return 'Invalid username or password.';   // same message: do not reveal which one was wrong
        }
        if (!(int) $user['is_active']) {
            AuditLog::record('login_blocked', "Login attempt on deactivated account [$username]", 'user', (int) $user['id'], (int) $user['id']);
            return 'This account has been deactivated. Contact the administrator.';
        }

        // Upgrade the hash automatically if PHP's default algorithm has become stronger.
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            DB::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$user['id']]);
        }

        Session::regenerate();                         // prevent session fixation
        Session::set('user_id', (int) $user['id']);
        Session::set('last_activity', time());
        DB::update('users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = ?', [$user['id']]);
        self::$user = null;
        AuditLog::record('login', 'User logged in', 'user', (int) $user['id'], (int) $user['id']);
        return null;
    }

    public static function logout(): void
    {
        if (self::check()) {
            AuditLog::record('logout', 'User logged out', 'user', self::id());
        }
        Session::destroy();
        self::$user = null;
    }

    /** The logged-in user (with role slug and technician id), or null. */
    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        $id = Session::get('user_id');
        if (!$id) {
            return null;
        }
        // Automatic logout after a period of inactivity.
        $idle = config('app')['session_lifetime'] * 60;
        if (time() - (int) Session::get('last_activity', 0) > $idle) {
            Session::destroy();
            Session::start();
            Session::flash('error', 'Your session expired due to inactivity. Please log in again.');
            return null;
        }
        Session::set('last_activity', time());

        $user = DB::one(
            'SELECT u.id, u.full_name, u.username, u.email, u.phone, u.is_active, r.slug AS role, r.name AS role_name,
                    t.id AS technician_id
               FROM users u
               JOIN roles r ON r.id = u.role_id
               LEFT JOIN technicians t ON t.user_id = u.id
              WHERE u.id = ?',
            [$id]
        );
        if (!$user || !(int) $user['is_active']) {
            Session::destroy();
            return null;
        }
        return self::$user = $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user() ? (int) self::user()['id'] : null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function technicianId(): ?int
    {
        $t = self::user()['technician_id'] ?? null;
        return $t ? (int) $t : null;
    }

    public static function is(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    /** Does the logged-in user hold this permission? (see config/permissions.php) */
    public static function can(string $permission): bool
    {
        return self::roleCan(self::role(), $permission);
    }

    /** Does a given role hold a permission? Used by services, which receive the acting user. */
    public static function roleCan(?string $role, string $permission): bool
    {
        self::$permissions ??= require BASE_PATH . '/config/permissions.php';
        return $role !== null && in_array($role, self::$permissions[$permission] ?? [], true);
    }

    /** The acting user as passed to services: ['id' => .., 'role' => .., 'technician_id' => ..]. */
    public static function actor(): array
    {
        $u = self::user();
        return ['id' => (int) $u['id'], 'role' => $u['role'], 'technician_id' => self::technicianId(), 'name' => $u['full_name']];
    }

    /** Stop the request with "403 Forbidden" unless the user holds the permission. */
    public static function authorize(string $permission): void
    {
        if (!self::can($permission)) {
            throw new HttpException(403, 'You do not have permission to perform this action.');
        }
    }
}
