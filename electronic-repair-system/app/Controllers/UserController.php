<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\ValidationException;
use App\Services\UserService;

/** Administrator management of staff accounts and roles. */
final class UserController extends Controller
{
    private const RULES = [
        'full_name' => 'required|min:3|max:100',
        'username'  => 'required|min:3|max:50|alpha_dash',
        'email'     => 'nullable|email|max:120',
        'phone'     => 'nullable|phone',
        'role'      => 'required|in:admin,receptionist,technician',
    ];

    public function index(): void
    {
        $users = DB::all(
            'SELECT u.*, r.slug AS role, r.name AS role_name, t.id AS technician_id FROM users u
               JOIN roles r ON r.id = u.role_id LEFT JOIN technicians t ON t.user_id = u.id
              ORDER BY u.is_active DESC, r.id, u.full_name'
        );
        $this->view('users/index', ['title' => 'Users', 'users' => $users, 'breadcrumbs' => ['Users' => null]]);
    }

    public function create(): void
    {
        $this->view('users/form', ['title' => 'New user', 'u' => null, 'breadcrumbs' => ['Users' => url('users'), 'New' => null]]);
    }

    public function store(): void
    {
        $data = $this->validate(self::RULES);
        try {
            UserService::checkPassword((string) ($_POST['password'] ?? ''), $_POST['password_confirmation'] ?? '');
            $id = UserService::create($data + ['password' => $_POST['password']], Auth::actor(), ['employment_status' => 'full_time']);
        } catch (ValidationException $e) {
            $this->failBack($e);
        }
        if ($data['role'] === 'technician') {
            flash_success('Account created. Complete the technician profile (specializations).');
            redirect('technicians/' . DB::value('SELECT id FROM technicians WHERE user_id = ?', [$id]) . '/edit');
        }
        flash_success("Account \"{$data['username']}\" created.");
        redirect('users');
    }

    public function edit(int $id): void
    {
        $u = $this->orFail(DB::one('SELECT u.*, r.slug AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$id]), 'User');
        $this->view('users/form', ['title' => 'Edit user', 'u' => $u, 'breadcrumbs' => ['Users' => url('users'), $u['full_name'] => null]]);
    }

    public function update(int $id): void
    {
        $this->orFail(DB::one('SELECT id FROM users WHERE id = ?', [$id]), 'User');
        $data = $this->validate(self::RULES);
        try {
            if (!empty($_POST['password'])) {
                UserService::checkPassword($_POST['password'], $_POST['password_confirmation'] ?? '');
                $data['password'] = $_POST['password'];
            }
            $existing = DB::one('SELECT employment_status, hire_date, notes FROM technicians WHERE user_id = ?', [$id]);
            $techProfile = $existing ? $existing + ['specializations' => array_column(DB::all('SELECT ts.specialization_id FROM technician_specializations ts JOIN technicians t ON t.id = ts.technician_id WHERE t.user_id = ?', [$id]), 'specialization_id')]
                                     : ['employment_status' => 'full_time'];
            UserService::update($id, $data, Auth::actor(), $techProfile);
        } catch (ValidationException $e) {
            $this->failBack($e);
        }
        flash_success('Account updated.');
        redirect('users');
    }

    public function toggle(int $id): void
    {
        $u = $this->orFail(DB::one('SELECT * FROM users WHERE id = ?', [$id]), 'User');
        $this->attempt(fn () => UserService::setActive($id, !(int) $u['is_active'], Auth::actor()),
            (int) $u['is_active'] ? 'Account deactivated. The user can no longer log in.' : 'Account activated.', 'users');
    }
}
