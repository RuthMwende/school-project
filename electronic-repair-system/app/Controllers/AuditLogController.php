<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Paginator;

/** Read-only view of the audit trail (administrators only). There is no edit or delete. */
final class AuditLogController extends Controller
{
    public function index(): void
    {
        $where = ['1=1'];
        $params = [];
        if ($u = (int) query('user')) { $where[] = 'a.user_id = ?'; $params[] = $u; }
        if ($act = query('action')) { $where[] = 'a.action = ?'; $params[] = $act; }
        if ($q = query('q')) { $where[] = 'a.description LIKE ?'; $params[] = "%$q%"; }
        if ($from = query('from')) { $where[] = 'a.created_at >= ?'; $params[] = $from . ' 00:00:00'; }
        if ($to = query('to')) { $where[] = 'a.created_at <= ?'; $params[] = $to . ' 23:59:59'; }
        $w = implode(' AND ', $where);
        $page = Paginator::query(
            "SELECT a.*, u.full_name AS user_name, u.username FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE $w ORDER BY a.id DESC",
            "SELECT COUNT(*) FROM audit_logs a WHERE $w",
            $params,
            30
        );
        $this->view('audit/index', [
            'title' => 'Audit log', 'page' => $page,
            'users' => DB::all('SELECT id, full_name FROM users ORDER BY full_name'),
            'actions' => array_column(DB::all('SELECT DISTINCT action FROM audit_logs ORDER BY action'), 'action'),
            'breadcrumbs' => ['Audit log' => null],
        ]);
    }
}
