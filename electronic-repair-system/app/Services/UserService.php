<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\ValidationException;

/**
 * User accounts and technician profiles.
 * A technician is a user with role "technician" plus a row in `technicians`
 * (employment status, specializations). Both are created together in one transaction.
 */
final class UserService
{
    public const MIN_PASSWORD = 8;

    public static function checkPassword(string $password, ?string $confirmation): void
    {
        if (strlen($password) < self::MIN_PASSWORD || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            throw new ValidationException('Password must be at least ' . self::MIN_PASSWORD . ' characters and contain letters and numbers.', ['password' => 'Too weak.']);
        }
        if ($confirmation !== null && $password !== $confirmation) {
            throw new ValidationException('The passwords do not match.', ['password_confirmation' => 'Does not match.']);
        }
    }

    private static function assertUnique(array $data, ?int $exceptId = null): void
    {
        $except = $exceptId ?? 0;
        if (DB::value('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$data['username'], $except])) {
            throw new ValidationException('That username is already taken.', ['username' => 'Already taken.']);
        }
        if (!empty($data['email']) && DB::value('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$data['email'], $except])) {
            throw new ValidationException('That email address is already used by another account.', ['email' => 'Already used.']);
        }
    }

    /** $data: full_name, username, email, phone, role (slug), password. Returns user id. */
    public static function create(array $data, ?array $actor, array $technician = []): int
    {
        self::assertUnique($data);
        $roleId = DB::value('SELECT id FROM roles WHERE slug = ?', [$data['role']]);
        if (!$roleId) {
            throw new ValidationException('Select a valid role.', ['role' => 'Invalid role.']);
        }
        return DB::transaction(function () use ($data, $roleId, $actor, $technician) {
            $id = DB::insert('users', [
                'role_id'       => $roleId,
                'full_name'     => $data['full_name'],
                'username'      => $data['username'],
                'email'         => $data['email'] ?: null,
                'phone'         => $data['phone'] ?: null,
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'is_active'     => 1,
            ]);
            if ($data['role'] === 'technician') {
                self::saveTechnicianProfile($id, $technician);
            }
            AuditLog::record('user_created', "Created {$data['role']} account '{$data['username']}' ({$data['full_name']})", 'user', $id, $actor['id'] ?? $id);
            return $id;
        });
    }

    public static function update(int $id, array $data, array $actor, array $technician = []): void
    {
        $user = DB::one('SELECT u.*, r.slug AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$id])
            ?? throw new ValidationException('User not found.');
        self::assertUnique($data, $id);
        $roleId = DB::value('SELECT id FROM roles WHERE slug = ?', [$data['role']]);
        if (!$roleId) {
            throw new ValidationException('Select a valid role.');
        }
        if ($user['role'] === 'admin' && $data['role'] !== 'admin') {
            self::assertOtherActiveAdmin($id, 'change the role of');
        }
        if ($id === $actor['id'] && $data['role'] !== $user['role']) {
            throw new ValidationException('You cannot change your own role.');
        }
        if ($user['role'] === 'technician' && $data['role'] !== 'technician'
            && DB::value("SELECT 1 FROM repair_jobs j JOIN technicians t ON t.id = j.technician_id JOIN repair_statuses s ON s.code = j.status WHERE t.user_id = ? AND s.is_open = 1 LIMIT 1", [$id])) {
            throw new ValidationException('This technician still has open jobs. Reassign them before changing the role.');
        }

        DB::transaction(function () use ($id, $data, $roleId, $actor, $technician, $user) {
            DB::update('users', [
                'role_id'   => $roleId,
                'full_name' => $data['full_name'],
                'username'  => $data['username'],
                'email'     => $data['email'] ?: null,
                'phone'     => $data['phone'] ?: null,
            ], 'id = ?', [$id]);
            if ($data['role'] === 'technician') {
                self::saveTechnicianProfile($id, $technician);
            } elseif ($user['role'] === 'technician') {
                DB::update('technicians', ['is_active' => 0], 'user_id = ?', [$id]);
            }
            if (!empty($data['password'])) {
                DB::update('users', ['password_hash' => password_hash($data['password'], PASSWORD_DEFAULT)], 'id = ?', [$id]);
                AuditLog::record('password_reset', "Password reset for '{$data['username']}' by administrator", 'user', $id, $actor['id']);
            }
            AuditLog::record('user_updated', "Updated account '{$data['username']}' (role {$data['role']})", 'user', $id, $actor['id']);
        });
    }

    public static function setActive(int $id, bool $active, array $actor): void
    {
        $user = DB::one('SELECT u.*, r.slug AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$id])
            ?? throw new ValidationException('User not found.');
        if ($id === $actor['id'] && !$active) {
            throw new ValidationException('You cannot deactivate your own account.');
        }
        if (!$active && $user['role'] === 'admin') {
            self::assertOtherActiveAdmin($id, 'deactivate');
        }
        if (!$active && $user['role'] === 'technician'
            && DB::value("SELECT 1 FROM repair_jobs j JOIN technicians t ON t.id = j.technician_id JOIN repair_statuses s ON s.code = j.status WHERE t.user_id = ? AND s.is_open = 1 AND j.status <> 'ready_for_collection' LIMIT 1", [$id])) {
            throw new ValidationException('This technician still has jobs in progress. Reassign them first.');
        }
        DB::transaction(function () use ($id, $active, $actor, $user) {
            DB::update('users', ['is_active' => $active ? 1 : 0], 'id = ?', [$id]);
            DB::update('technicians', ['is_active' => $active ? 1 : 0], 'user_id = ?', [$id]);
            AuditLog::record($active ? 'user_activated' : 'user_deactivated', ($active ? 'Activated' : 'Deactivated') . " account '{$user['username']}'", 'user', $id, $actor['id']);
        });
    }

    public static function changeOwnPassword(int $id, string $current, string $new, ?string $confirm): void
    {
        $hash = DB::value('SELECT password_hash FROM users WHERE id = ?', [$id]);
        if (!$hash || !password_verify($current, $hash)) {
            throw new ValidationException('Your current password is incorrect.', ['current_password' => 'Incorrect.']);
        }
        self::checkPassword($new, $confirm);
        DB::update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], 'id = ?', [$id]);
        AuditLog::record('password_changed', 'User changed own password', 'user', $id, $id);
    }

    /** $technician: employment_status, hire_date, notes, specializations (array of ids) */
    private static function saveTechnicianProfile(int $userId, array $technician): void
    {
        $existing = DB::value('SELECT id FROM technicians WHERE user_id = ?', [$userId]);
        $fields = [
            'employment_status' => $technician['employment_status'] ?? 'full_time',
            'hire_date'         => $technician['hire_date'] ?? null,
            'notes'             => $technician['notes'] ?? null,
            'is_active'         => ($technician['employment_status'] ?? '') === 'terminated' ? 0 : 1,
        ];
        if ($existing) {
            DB::update('technicians', $fields, 'id = ?', [$existing]);
            $techId = (int) $existing;
        } else {
            $techId = DB::insert('technicians', $fields + ['user_id' => $userId]);
        }
        DB::run('DELETE FROM technician_specializations WHERE technician_id = ?', [$techId]);
        foreach (array_unique(array_map('intval', $technician['specializations'] ?? [])) as $specId) {
            if ($specId > 0 && DB::value('SELECT 1 FROM specializations WHERE id = ?', [$specId])) {
                DB::insert('technician_specializations', ['technician_id' => $techId, 'specialization_id' => $specId]);
            }
        }
    }

    private static function assertOtherActiveAdmin(int $userId, string $verb): void
    {
        $others = (int) DB::value(
            "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.slug = 'admin' AND u.is_active = 1 AND u.id <> ?",
            [$userId]
        );
        if ($others === 0) {
            throw new ValidationException("You cannot $verb the last active administrator.");
        }
    }
}
