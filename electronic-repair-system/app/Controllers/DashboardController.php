<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;

/**
 * Dashboard: live figures calculated from the database on every visit
 * (nothing is hard-coded). What is shown depends on the user's role.
 */
final class DashboardController extends Controller
{
    public function index(): void
    {
        $actor = Auth::actor();
        $isTech = $actor['role'] === 'technician';
        $financial = Auth::can('reports.financial');

        // Technicians see figures for their own jobs only.
        $scope = $isTech ? ' AND j.technician_id = ' . (int) $actor['technician_id'] : '';

        $count = fn (string $where) => (int) DB::value("SELECT COUNT(*) FROM repair_jobs j WHERE $where $scope");

        $stats = [
            'customers'        => $isTech ? null : (int) DB::value('SELECT COUNT(*) FROM customers WHERE is_archived = 0'),
            'devices'          => $isTech ? null : (int) DB::value('SELECT COUNT(*) FROM devices WHERE is_archived = 0'),
            'jobs_total'       => $count('1=1'),
            'received_today'   => $count('DATE(j.received_at) = CURDATE()'),
            'awaiting_diag'    => $count("j.status IN ('received','under_diagnosis')"),
            'awaiting_approval'=> $count("j.status = 'awaiting_approval'"),
            'awaiting_parts'   => $count("j.status = 'awaiting_parts'"),
            'in_progress'      => $count("j.status = 'in_repair'"),
            'completed'        => $count("j.status IN ('completed','ready_for_collection','collected')"),
            'ready'            => $count("j.status = 'ready_for_collection'"),
            'low_stock'        => (int) DB::value('SELECT COUNT(*) FROM spare_parts WHERE is_active = 1 AND quantity_in_stock <= reorder_level'),
            'revenue'          => $financial ? (float) DB::value('SELECT COALESCE(SUM(amount),0) FROM payments WHERE is_reversed = 0') : null,
            'revenue_month'    => $financial ? (float) DB::value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE is_reversed = 0 AND paid_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')") : null,
            'outstanding'      => Auth::can('invoices.view') ? (float) DB::value("SELECT COALESCE(SUM(balance),0) FROM v_invoice_totals WHERE payment_status IN ('unpaid','partially_paid')") : null,
            'pending_parts'    => Auth::can('parts.issue') ? (int) DB::value("SELECT COUNT(*) FROM repair_parts WHERE status = 'requested'") : null,
            'pending_quotes'   => Auth::can('quotations.view') ? (int) DB::value("SELECT COUNT(*) FROM quotations WHERE status = 'pending'") : null,
        ];

        $statusDistribution = DB::all(
            "SELECT s.code, s.label, s.colour, COUNT(j.id) AS total
               FROM repair_statuses s
               LEFT JOIN repair_jobs j ON j.status = s.code $scope
              GROUP BY s.code, s.label, s.colour, s.sort_order
              ORDER BY s.sort_order"
        );

        // Last 6 months: jobs received / completed (and revenue for admins).
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $key = date('Y-m', strtotime("first day of -$i month"));
            $months[$key] = ['label' => date('M Y', strtotime($key . '-01')), 'received' => 0, 'completed' => 0, 'revenue' => 0.0];
        }
        $start = array_key_first($months) . '-01';
        foreach (DB::all("SELECT DATE_FORMAT(received_at, '%Y-%m') m, COUNT(*) n FROM repair_jobs j WHERE received_at >= ? $scope GROUP BY m", [$start]) as $r) {
            if (isset($months[$r['m']])) $months[$r['m']]['received'] = (int) $r['n'];
        }
        foreach (DB::all("SELECT DATE_FORMAT(completed_at, '%Y-%m') m, COUNT(*) n FROM repair_jobs j WHERE completed_at >= ? $scope GROUP BY m", [$start]) as $r) {
            if (isset($months[$r['m']])) $months[$r['m']]['completed'] = (int) $r['n'];
        }
        if ($financial) {
            foreach (DB::all("SELECT DATE_FORMAT(paid_at, '%Y-%m') m, SUM(amount) s FROM payments WHERE is_reversed = 0 AND paid_at >= ? GROUP BY m", [$start]) as $r) {
                if (isset($months[$r['m']])) $months[$r['m']]['revenue'] = (float) $r['s'];
            }
        }

        $recentJobs = DB::all(
            "SELECT j.id, j.reference, j.status, j.priority, j.received_at, j.estimated_completion, d.brand, d.model, dc.name AS category,
                    c.full_name AS customer_name, tu.full_name AS technician_name
               FROM repair_jobs j
               JOIN devices d ON d.id = j.device_id JOIN device_categories dc ON dc.id = d.category_id
               JOIN customers c ON c.id = d.customer_id
               LEFT JOIN technicians t ON t.id = j.technician_id LEFT JOIN users tu ON tu.id = t.user_id
              WHERE 1=1 $scope
              ORDER BY " . ($isTech ? "FIELD(j.status,'collected','cancelled','ready_for_collection'), j.priority = 'urgent' DESC, j.received_at DESC" : 'j.received_at DESC') . "
              LIMIT 8"
        );

        $recentPayments = Auth::can('payments.view') ? DB::all(
            'SELECT p.id, p.receipt_number, p.amount, p.method, p.paid_at, p.is_reversed, c.full_name AS customer_name, j.reference
               FROM payments p JOIN invoices i ON i.id = p.invoice_id JOIN repair_jobs j ON j.id = i.repair_job_id
               JOIN devices d ON d.id = j.device_id JOIN customers c ON c.id = d.customer_id
              ORDER BY p.paid_at DESC, p.id DESC LIMIT 6'
        ) : [];

        $lowStock = DB::all('SELECT id, sku, name, quantity_in_stock, reorder_level FROM spare_parts WHERE is_active = 1 AND quantity_in_stock <= reorder_level ORDER BY quantity_in_stock, name LIMIT 6');

        $overdue = DB::all(
            "SELECT j.id, j.reference, j.estimated_completion, d.brand, d.model, s.label
               FROM repair_jobs j JOIN devices d ON d.id = j.device_id JOIN repair_statuses s ON s.code = j.status
              WHERE s.is_open = 1 AND j.status NOT IN ('completed','ready_for_collection')
                AND j.estimated_completion IS NOT NULL AND j.estimated_completion < CURDATE() $scope
              ORDER BY j.estimated_completion LIMIT 6"
        );

        $this->view('dashboard/index', [
            'title' => 'Dashboard',
            'stats' => $stats,
            'statusDistribution' => $statusDistribution,
            'months' => array_values($months),
            'recentJobs' => $recentJobs,
            'recentPayments' => $recentPayments,
            'lowStock' => $lowStock,
            'overdue' => $overdue,
            'isTech' => $isTech,
            'financial' => $financial,
        ]);
    }

    /** Global search box in the top bar. Results respect the user's permissions. */
    public function search(): void
    {
        $q = query('q');
        $actor = Auth::actor();
        $results = ['repairs' => [], 'customers' => [], 'devices' => [], 'invoices' => []];

        if (mb_strlen($q) >= 2) {
            $like = '%' . $q . '%';
            $techScope = $actor['role'] === 'technician' ? ' AND j.technician_id = ' . (int) $actor['technician_id'] : '';
            $results['repairs'] = DB::all(
                "SELECT j.id, j.reference, j.status, j.reported_fault, d.brand, d.model, c.full_name AS customer_name
                   FROM repair_jobs j JOIN devices d ON d.id = j.device_id JOIN customers c ON c.id = d.customer_id
                  WHERE (j.reference LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ? OR d.imei LIKE ? OR d.serial_number LIKE ? OR d.model LIKE ?) $techScope
                  ORDER BY j.received_at DESC LIMIT 15",
                [$like, $like, $like, $like, $like, $like]
            );
            if (Auth::can('customers.view')) {
                $results['customers'] = DB::all(
                    'SELECT id, customer_code, full_name, phone, email, is_archived FROM customers
                      WHERE full_name LIKE ? OR phone LIKE ? OR alt_phone LIKE ? OR email LIKE ? OR customer_code LIKE ?
                      ORDER BY full_name LIMIT 10',
                    [$like, $like, $like, $like, $like]
                );
            }
            if (Auth::can('devices.view')) {
                $results['devices'] = DB::all(
                    'SELECT d.id, d.brand, d.model, d.imei, d.serial_number, dc.name AS category, c.full_name AS customer_name
                       FROM devices d JOIN device_categories dc ON dc.id = d.category_id JOIN customers c ON c.id = d.customer_id
                      WHERE d.imei LIKE ? OR d.serial_number LIKE ? OR d.model LIKE ? OR d.brand LIKE ?
                      ORDER BY d.created_at DESC LIMIT 10',
                    [$like, $like, $like, $like]
                );
            }
            if (Auth::can('invoices.view')) {
                $results['invoices'] = DB::all(
                    'SELECT i.id, i.invoice_number, t.total, t.payment_status, j.reference
                       FROM invoices i JOIN v_invoice_totals t ON t.invoice_id = i.id JOIN repair_jobs j ON j.id = i.repair_job_id
                      WHERE i.invoice_number LIKE ? OR i.id IN (SELECT invoice_id FROM payments WHERE receipt_number LIKE ? OR transaction_ref LIKE ?)
                      ORDER BY i.issued_at DESC LIMIT 10',
                    [$like, $like, $like]
                );
            }
        }
        $this->view('dashboard/search', ['title' => 'Search', 'q' => $q, 'results' => $results, 'breadcrumbs' => ['Search' => null]]);
    }
}
