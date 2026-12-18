<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\ValidationException;
use App\Services\UserService;

/**
 * Technicians = user accounts with the "technician" role + a technician profile
 * (employment status, specializations). Creating a technician therefore also
 * creates his/her login, so assigned jobs appear in his/her own dashboard.
 */
final class TechnicianController extends Controller
{
    private const RULES = [
        'full_name'         => 'required|min:3|max:100',
        'username'          => 'required|min:3|max:50|alpha_dash',
        'email'             => 'nullable|email|max:120',
        'phone'             => 'required|phone',
        'employment_status' => 'required|in:full_time,part_time,contract,intern,terminated',
        'hire_date'         => 'nullable|date|not_future',
        'notes'             => 'nullable|max:255',
    ];

    public function index(): void
    {
        $technicians = DB::all(
            "SELECT t.*, u.full_name, u.username, u.email, u.phone, u.is_active AS user_active, u.last_login_at,
                    (SELECT GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR ', ') FROM technician_specializations ts JOIN specializations s ON s.id = ts.specialization_id WHERE ts.technician_id = t.id) AS specializations,
                    (SELECT COUNT(*) FROM repair_jobs j JOIN repair_statuses rs ON rs.code = j.status WHERE j.technician_id = t.id AND rs.is_open = 1 AND j.status NOT IN ('completed','ready_for_collection')) AS active_jobs,
                    (SELECT COUNT(*) FROM repair_jobs j WHERE j.technician_id = t.id AND j.status IN ('completed','ready_for_collection','collected')) AS completed_jobs,
                    (SELECT COUNT(*) FROM repair_jobs j WHERE j.technician_id = t.id AND j.completed_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) AS completed_month
               FROM technicians t JOIN users u ON u.id = t.user_id
              ORDER BY t.is_active DESC, u.full_name"
        );
        $maxLoad = max(1, ...array_map(fn ($t) => (int) $t['active_jobs'], $technicians ?: [['active_jobs' => 1]]));
        $this->view('technicians/index', ['title' => 'Technicians', 'technicians' => $technicians, 'maxLoad' => $maxLoad, 'breadcrumbs' => ['Technicians' => null]]);
    }

    public function create(): void
    {
        $this->view('technicians/form', ['title' => 'Register technician', 'tech' => null, 'selectedSpecs' => [],
            'specializations' => DB::all('SELECT * FROM specializations ORDER BY name'),
            'breadcrumbs' => ['Technicians' => url('technicians'), 'Register' => null]]);
    }

    public function store(): void
    {
        $data = $this->validate(self::RULES);
        try {
            UserService::checkPassword((string) ($_POST['password'] ?? ''), $_POST['password_confirmation'] ?? '');
            $userId = UserService::create($data + ['role' => 'technician', 'password' => $_POST['password']], Auth::actor(), $this->profile($data));
        } catch (ValidationException $e) {
            $this->failBack($e);
        }
        $techId = DB::value('SELECT id FROM technicians WHERE user_id = ?', [$userId]);
        flash_success("Technician {$data['full_name']} registered. They can now log in as \"{$data['username']}\".");
        redirect("technicians/$techId");
    }

    public function show(int $id): void
    {
        $tech = $this->orFail($this->find($id), 'Technician');
        $jobs = DB::all(
            "SELECT j.id, j.reference, j.status, j.priority, j.received_at, j.completed_at, j.estimated_completion, d.brand, d.model, dc.name AS category, c.full_name AS customer_name, rs.is_open
               FROM repair_jobs j JOIN devices d ON d.id = j.device_id JOIN device_categories dc ON dc.id = d.category_id
               JOIN customers c ON c.id = d.customer_id JOIN repair_statuses rs ON rs.code = j.status
              WHERE j.technician_id = ? ORDER BY rs.is_open DESC, j.received_at DESC LIMIT 100",
            [$id]
        );
        $stats = DB::one(
            "SELECT COUNT(*) AS total,
                    SUM(j.status IN ('completed','ready_for_collection','collected')) AS completed,
                    SUM(rs.is_open = 1 AND j.status NOT IN ('completed','ready_for_collection')) AS active,
                    AVG(CASE WHEN j.completed_at IS NOT NULL THEN TIMESTAMPDIFF(HOUR, j.received_at, j.completed_at) END) AS avg_hours
               FROM repair_jobs j JOIN repair_statuses rs ON rs.code = j.status WHERE j.technician_id = ?",
            [$id]
        );
        $this->view('technicians/show', ['title' => $tech['full_name'], 'tech' => $tech, 'jobs' => $jobs, 'stats' => $stats,
            'breadcrumbs' => ['Technicians' => url('technicians'), $tech['full_name'] => null]]);
    }

    public function edit(int $id): void
    {
        $tech = $this->orFail($this->find($id), 'Technician');
        $this->view('technicians/form', ['title' => 'Edit technician', 'tech' => $tech,
            'selectedSpecs' => array_map('intval', array_column(DB::all('SELECT specialization_id FROM technician_specializations WHERE technician_id = ?', [$id]), 'specialization_id')),
            'specializations' => DB::all('SELECT * FROM specializations ORDER BY name'),
            'breadcrumbs' => ['Technicians' => url('technicians'), $tech['full_name'] => url("technicians/$id"), 'Edit' => null]]);
    }

    public function update(int $id): void
    {
        $tech = $this->orFail($this->find($id), 'Technician');
        $data = $this->validate(self::RULES);
        try {
            if (!empty($_POST['password'])) {
                UserService::checkPassword($_POST['password'], $_POST['password_confirmation'] ?? '');
                $data['password'] = $_POST['password'];
            }
            if ($data['employment_status'] === 'terminated' && $this->hasActiveJobs($id)) {
                throw new ValidationException('Reassign this technician\'s active jobs before marking them as terminated.');
            }
            UserService::update((int) $tech['user_id'], $data + ['role' => 'technician'], Auth::actor(), $this->profile($data));
            if ($data['employment_status'] === 'terminated' && $tech['user_active']) {
                UserService::setActive((int) $tech['user_id'], false, Auth::actor());
            }
        } catch (ValidationException $e) {
            $this->failBack($e);
        }
        flash_success('Technician updated.');
        redirect("technicians/$id");
    }

    public function toggle(int $id): void
    {
        $tech = $this->orFail($this->find($id), 'Technician');
        $activate = !(int) $tech['user_active'];
        $this->attempt(fn () => UserService::setActive((int) $tech['user_id'], $activate, Auth::actor()),
            $activate ? 'Technician activated.' : 'Technician deactivated. They can no longer log in or receive jobs.', "technicians/$id");
    }

    private function find(int $id): ?array
    {
        return DB::one(
            'SELECT t.*, u.full_name, u.username, u.email, u.phone, u.is_active AS user_active, u.last_login_at,
                    (SELECT GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR \', \') FROM technician_specializations ts JOIN specializations s ON s.id = ts.specialization_id WHERE ts.technician_id = t.id) AS specializations
               FROM technicians t JOIN users u ON u.id = t.user_id WHERE t.id = ?',
            [$id]
        );
    }

    private function hasActiveJobs(int $techId): bool
    {
        return (bool) DB::value("SELECT 1 FROM repair_jobs j JOIN repair_statuses s ON s.code = j.status WHERE j.technician_id = ? AND s.is_open = 1 AND j.status <> 'ready_for_collection' LIMIT 1", [$techId]);
    }

    private function profile(array $data): array
    {
        return [
            'employment_status' => $data['employment_status'],
            'hire_date'         => $data['hire_date'],
            'notes'             => $data['notes'],
            'specializations'   => is_array($_POST['specializations'] ?? null) ? $_POST['specializations'] : [],
        ];
    }
}
