<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\ValidationException;
use App\Services\AuditLog;
use App\Services\UserService;

/** Every user can update their own contact details and password (not their role or username). */
final class ProfileController extends Controller
{
    public function show(): void
    {
        $user = DB::one('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [Auth::id()]);
        $activity = DB::all('SELECT action, description, created_at FROM audit_logs WHERE user_id = ? ORDER BY id DESC LIMIT 10', [Auth::id()]);
        $this->view('profile/show', ['title' => 'My profile', 'user' => $user, 'activity' => $activity, 'breadcrumbs' => ['My profile' => null]]);
    }

    public function update(): void
    {
        $data = $this->validate(['full_name' => 'required|min:3|max:100', 'email' => 'nullable|email|max:120', 'phone' => 'nullable|phone']);
        if ($data['email'] && DB::value('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$data['email'], Auth::id()])) {
            $this->failBack(new ValidationException('That email is used by another account.', ['email' => 'Already in use.']));
        }
        DB::update('users', ['full_name' => $data['full_name'], 'email' => $data['email'] ?: null, 'phone' => $data['phone'] ?: null], 'id = ?', [Auth::id()]);
        AuditLog::record('profile_updated', 'Updated own profile details', 'user', Auth::id());
        flash_success('Profile updated.');
        redirect('profile');
    }

    public function password(): void
    {
        try {
            UserService::changeOwnPassword(Auth::id(), (string) ($_POST['current_password'] ?? ''), (string) ($_POST['password'] ?? ''), $_POST['password_confirmation'] ?? '');
        } catch (ValidationException $e) {
            $this->failBack($e, 'profile');
        }
        flash_success('Password changed.');
        redirect('profile');
    }
}
