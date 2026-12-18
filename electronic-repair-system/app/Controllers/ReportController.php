<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Services\AuditLog;

/**
 * Management reports.
 *
 * Every report is described the same way: a title, a list of columns (with a
 * type used for formatting), the rows, optional totals and an optional chart.
 * One generic view renders it on screen; the same data can be printed
 * (?print=1) or downloaded as CSV (?export=csv) for Excel.
 * Date filters default to the current month.
 */
final class ReportController extends Controller
{
    private string $from;
    private string $to;

    public function __construct()
    {
        $this->from = $this->date(query('from')) ?? date('Y-m-01');
        $this->to = $this->date(query('to')) ?? date('Y-m-d');
        if ($this->from > $this->to) {
            [$this->from, $this->to] = [$this->to, $this->from];
        }
    }

    public function index(): void
    {
        $this->view('reports/index', ['title' => 'Reports', 'breadcrumbs' => ['Reports' => null]]);
    }

    /** Repairs report, viewed by period, status, device category, overdue or collected. */
    public function repairs(): void
    {
        $view = query('view') ?: 'day';
        $range = [$this->from . ' 00:00:00', $this->to . ' 23:59:59'];
        $views = [
            'day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly', 'status' => 'By status',
            'category' => 'By device category', 'overdue' => 'Pending & overdue', 'list' => 'Full list',
        ];

        if (in_array($view, ['day', 'week', 'month'], true)) {
            $period = match ($view) {
                'day'   => "DATE_FORMAT(j.received_at, '%Y-%m-%d')",
                'week'  => "CONCAT(YEARWEEK(j.received_at, 3) DIV 100, '-W', LPAD(YEARWEEK(j.received_at, 3) MOD 100, 2, '0'))",
                'month' => "DATE_FORMAT(j.received_at, '%Y-%m')",
            };
            $rows = DB::all(
                "SELECT $period AS period, COUNT(*) AS received,
                        SUM(j.status IN ('completed','ready_for_collection','collected')) AS completed,
                        SUM(j.status = 'collected') AS collected,
                        SUM(j.status = 'cancelled') AS cancelled,
                        SUM(s.is_open = 1) AS still_open
                   FROM repair_jobs j JOIN repair_statuses s ON s.code = j.status
                  WHERE j.received_at BETWEEN ? AND ? GROUP BY period ORDER BY period",
                $range
            );
            $this->output([
                'title' => $views[$view] . ' repairs report',
                'columns' => ['period' => ['Period', 'text'], 'received' => ['Received', 'int'], 'completed' => ['Completed', 'int'],
                              'collected' => ['Collected', 'int'], 'cancelled' => ['Cancelled', 'int'], 'still_open' => ['Still open', 'int']],
                'rows' => $rows,
                'totals' => $this->sum($rows, ['received', 'completed', 'collected', 'cancelled', 'still_open']),
                'chart' => ['type' => 'bar', 'label' => 'period', 'series' => ['received' => 'Received', 'completed' => 'Completed']],
                'views' => $views, 'view' => $view, 'note' => 'Jobs counted by the date they were received; status as at today.',
            ]);
        }

        if ($view === 'status') {
            $rows = DB::all(
                'SELECT s.label AS status, COUNT(j.id) AS jobs, ROUND(100 * COUNT(j.id) / NULLIF((SELECT COUNT(*) FROM repair_jobs WHERE received_at BETWEEN ? AND ?), 0), 1) AS pct
                   FROM repair_statuses s LEFT JOIN repair_jobs j ON j.status = s.code AND j.received_at BETWEEN ? AND ?
                  GROUP BY s.code, s.label, s.sort_order ORDER BY s.sort_order',
                [...$range, ...$range]
            );
            $this->output(['title' => 'Repairs by status', 'columns' => ['status' => ['Status', 'text'], 'jobs' => ['Jobs', 'int'], 'pct' => ['% of jobs', 'pct']],
                'rows' => $rows, 'totals' => $this->sum($rows, ['jobs']), 'chart' => ['type' => 'doughnut', 'label' => 'status', 'series' => ['jobs' => 'Jobs']],
                'views' => $views, 'view' => $view]);
        }

        if ($view === 'category') {
            $rows = DB::all(
                "SELECT dc.name AS category, COUNT(j.id) AS jobs,
                        SUM(j.status IN ('completed','ready_for_collection','collected')) AS completed,
                        ROUND(AVG(CASE WHEN j.completed_at IS NOT NULL THEN TIMESTAMPDIFF(HOUR, j.received_at, j.completed_at) / 24 END), 1) AS avg_days,
                        COALESCE(SUM(t.total), 0) AS invoiced
                   FROM device_categories dc
                   LEFT JOIN devices d ON d.category_id = dc.id
                   LEFT JOIN repair_jobs j ON j.device_id = d.id AND j.received_at BETWEEN ? AND ?
                   LEFT JOIN invoices i ON i.repair_job_id = j.id AND i.is_void = 0
                   LEFT JOIN v_invoice_totals t ON t.invoice_id = i.id
                  GROUP BY dc.id, dc.name ORDER BY jobs DESC",
                $range
            );
            $this->output(['title' => 'Repairs by device category', 'columns' => ['category' => ['Category', 'text'], 'jobs' => ['Jobs', 'int'], 'completed' => ['Completed', 'int'],
                'avg_days' => ['Avg. days to complete', 'decimal'], 'invoiced' => ['Invoiced', 'money']],
                'rows' => $rows, 'totals' => $this->sum($rows, ['jobs', 'completed', 'invoiced']), 'chart' => ['type' => 'bar', 'label' => 'category', 'series' => ['jobs' => 'Jobs']],
                'views' => $views, 'view' => $view]);
        }

        if ($view === 'overdue') {
            // Snapshot of all open work (not limited by date) — what is pending right now.
            $rows = DB::all(
                "SELECT j.reference, j.received_at, j.estimated_completion, s.label AS status, c.full_name AS customer, c.phone,
                        CONCAT(d.brand, ' ', d.model) AS device, COALESCE(tu.full_name, 'Unassigned') AS technician,
                        DATEDIFF(CURDATE(), j.received_at) AS days_open,
                        GREATEST(DATEDIFF(CURDATE(), j.estimated_completion), 0) AS days_late
                   FROM repair_jobs j JOIN repair_statuses s ON s.code = j.status
                   JOIN devices d ON d.id = j.device_id JOIN customers c ON c.id = d.customer_id
                   LEFT JOIN technicians t ON t.id = j.technician_id LEFT JOIN users tu ON tu.id = t.user_id
                  WHERE s.is_open = 1 AND j.status NOT IN ('completed','ready_for_collection')
                  ORDER BY (j.estimated_completion < CURDATE()) DESC, j.estimated_completion, j.received_at"
            );
            $this->output(['title' => 'Pending and overdue repairs', 'dateless' => true,
                'columns' => ['reference' => ['Job', 'text'], 'received_at' => ['Received', 'date'], 'estimated_completion' => ['Promised', 'date'], 'status' => ['Status', 'text'],
                    'customer' => ['Customer', 'text'], 'phone' => ['Phone', 'text'], 'device' => ['Device', 'text'], 'technician' => ['Technician', 'text'],
                    'days_open' => ['Days open', 'int'], 'days_late' => ['Days late', 'int']],
                'rows' => $rows, 'views' => $views, 'view' => $view, 'note' => 'All repairs still in progress today. "Days late" counts from the promised completion date.']);
        }

        $rows = DB::all(
            "SELECT j.reference, j.received_at, s.label AS status, c.full_name AS customer, dc.name AS category, CONCAT(d.brand, ' ', d.model) AS device,
                    COALESCE(tu.full_name, '') AS technician, j.completed_at, t.total, t.balance
               FROM repair_jobs j JOIN repair_statuses s ON s.code = j.status
               JOIN devices d ON d.id = j.device_id JOIN device_categories dc ON dc.id = d.category_id JOIN customers c ON c.id = d.customer_id
               LEFT JOIN technicians te ON te.id = j.technician_id LEFT JOIN users tu ON tu.id = te.user_id
               LEFT JOIN invoices i ON i.repair_job_id = j.id AND i.is_void = 0 LEFT JOIN v_invoice_totals t ON t.invoice_id = i.id
              WHERE j.received_at BETWEEN ? AND ? ORDER BY j.received_at",
            $range
        );
        $this->output(['title' => 'Repair jobs list', 'columns' => ['reference' => ['Job', 'text'], 'received_at' => ['Received', 'date'], 'status' => ['Status', 'text'],
            'customer' => ['Customer', 'text'], 'category' => ['Category', 'text'], 'device' => ['Device', 'text'], 'technician' => ['Technician', 'text'],
            'completed_at' => ['Completed', 'date'], 'total' => ['Invoice total', 'money'], 'balance' => ['Balance', 'money']],
            'rows' => $rows, 'totals' => $this->sum($rows, ['total', 'balance']), 'views' => $views, 'view' => 'list']);
    }

    public function technicians(): void
    {
        $range = [$this->from . ' 00:00:00', $this->to . ' 23:59:59'];
        $rows = DB::all(
            "SELECT u.full_name AS technician,
                    (SELECT COUNT(*) FROM technician_assignments a WHERE a.technician_id = t.id AND a.assigned_at BETWEEN ? AND ?) AS assigned,
                    (SELECT COUNT(*) FROM repair_jobs j WHERE j.technician_id = t.id AND j.completed_at BETWEEN ? AND ?) AS completed,
                    (SELECT ROUND(AVG(TIMESTAMPDIFF(HOUR, j.received_at, j.completed_at)) / 24, 1) FROM repair_jobs j WHERE j.technician_id = t.id AND j.completed_at BETWEEN ? AND ?) AS avg_days,
                    (SELECT COUNT(*) FROM repair_jobs j JOIN repair_statuses s ON s.code = j.status WHERE j.technician_id = t.id AND s.is_open = 1 AND j.status NOT IN ('completed','ready_for_collection')) AS active_now,
                    (SELECT COUNT(*) FROM repair_jobs j JOIN repair_statuses s ON s.code = j.status WHERE j.technician_id = t.id AND s.is_open = 1 AND j.status NOT IN ('completed','ready_for_collection') AND j.estimated_completion < CURDATE()) AS overdue_now,
                    (SELECT COALESCE(SUM(ii.quantity * ii.unit_price), 0) FROM repair_jobs j JOIN invoices i ON i.repair_job_id = j.id AND i.is_void = 0
                       JOIN invoice_items ii ON ii.invoice_id = i.id AND ii.item_type = 'labour' WHERE j.technician_id = t.id AND j.completed_at BETWEEN ? AND ?) AS labour_value
               FROM technicians t JOIN users u ON u.id = t.user_id
              ORDER BY completed DESC, u.full_name",
            [...$range, ...$range, ...$range, ...$range]
        );
        $this->output(['title' => 'Technician performance', 'columns' => ['technician' => ['Technician', 'text'], 'assigned' => ['Jobs assigned', 'int'],
            'completed' => ['Jobs completed', 'int'], 'avg_days' => ['Avg. days to complete', 'decimal'], 'active_now' => ['Active now', 'int'],
            'overdue_now' => ['Overdue now', 'int'], 'labour_value' => ['Labour billed', 'money']],
            'rows' => $rows, 'totals' => $this->sum($rows, ['assigned', 'completed', 'active_now', 'overdue_now', 'labour_value']),
            'chart' => ['type' => 'bar', 'label' => 'technician', 'series' => ['completed' => 'Completed', 'assigned' => 'Assigned']],
            'note' => '"Active now" and "Overdue now" are as at today; other columns use the selected period.']);
    }

    public function customers(): void
    {
        $range = [$this->from . ' 00:00:00', $this->to . ' 23:59:59'];
        $rows = DB::all(
            "SELECT c.customer_code, c.full_name AS customer, c.phone, COUNT(j.id) AS repairs,
                    MAX(j.received_at) AS last_visit, COALESCE(SUM(t.total), 0) AS invoiced, COALESCE(SUM(t.amount_paid), 0) AS paid,
                    COALESCE(SUM(GREATEST(t.balance, 0)), 0) AS balance
               FROM customers c
               JOIN devices d ON d.customer_id = c.id
               JOIN repair_jobs j ON j.device_id = d.id AND j.received_at BETWEEN ? AND ?
               LEFT JOIN invoices i ON i.repair_job_id = j.id AND i.is_void = 0
               LEFT JOIN v_invoice_totals t ON t.invoice_id = i.id
              GROUP BY c.id, c.customer_code, c.full_name, c.phone
              ORDER BY repairs DESC, invoiced DESC",
            $range
        );
        $new = (int) DB::value('SELECT COUNT(*) FROM customers WHERE created_at BETWEEN ? AND ?', $range);
        $this->output(['title' => 'Customer repair history', 'columns' => ['customer_code' => ['Code', 'text'], 'customer' => ['Customer', 'text'], 'phone' => ['Phone', 'text'],
            'repairs' => ['Repairs', 'int'], 'last_visit' => ['Last visit', 'date'], 'invoiced' => ['Invoiced', 'money'], 'paid' => ['Paid', 'money'], 'balance' => ['Balance', 'money']],
            'rows' => $rows, 'totals' => $this->sum($rows, ['repairs', 'invoiced', 'paid', 'balance']),
            'note' => "Customers who brought devices in the period. New customers registered in the period: $new."]);
    }

    public function inventory(): void
    {
        $low = query('stock') === 'low';
        $rows = DB::all(
            'SELECT p.sku, p.name, c.name AS category, p.quantity_in_stock, p.reorder_level, p.purchase_price, p.selling_price,
                    p.quantity_in_stock * p.purchase_price AS stock_value, COALESCE(s.name, \'\') AS supplier
               FROM spare_parts p JOIN spare_part_categories c ON c.id = p.category_id LEFT JOIN suppliers s ON s.id = p.default_supplier_id
              WHERE p.is_active = 1' . ($low ? ' AND p.quantity_in_stock <= p.reorder_level' : '') . '
              ORDER BY ' . ($low ? 'p.quantity_in_stock - p.reorder_level, ' : 'c.name, ') . 'p.name'
        );
        $columns = ['sku' => ['SKU', 'text'], 'name' => ['Part', 'text'], 'category' => ['Category', 'text'], 'quantity_in_stock' => ['In stock', 'int'],
            'reorder_level' => ['Re-order level', 'int'], 'selling_price' => ['Selling price', 'money']];
        if (can('inventory.cost')) {
            $columns += ['purchase_price' => ['Cost price', 'money'], 'stock_value' => ['Stock value (cost)', 'money']];
        }
        $columns['supplier'] = ['Usual supplier', 'text'];
        $this->output(['title' => $low ? 'Low stock report' : 'Inventory stock report', 'dateless' => true, 'columns' => $columns, 'rows' => $rows,
            'totals' => $this->sum($rows, ['quantity_in_stock', 'stock_value']),
            'views' => ['all' => 'All parts', 'low' => 'Low stock only'], 'view' => $low ? 'low' : 'all', 'viewParam' => 'stock',
            'note' => 'Stock levels as at ' . fmt_datetime(date('Y-m-d H:i:s')) . '.']);
    }

    public function partsUsage(): void
    {
        $range = [$this->from . ' 00:00:00', $this->to . ' 23:59:59'];
        $rows = DB::all(
            "SELECT p.sku, p.name, c.name AS category,
                    SUM(CASE WHEN it.txn_type = 'repair_out' THEN -it.quantity ELSE 0 END) AS issued,
                    SUM(CASE WHEN it.txn_type = 'repair_return' THEN it.quantity ELSE 0 END) AS returned,
                    SUM(CASE WHEN it.txn_type = 'repair_out' THEN -it.quantity WHEN it.txn_type = 'repair_return' THEN -it.quantity ELSE 0 END) AS net_used,
                    COUNT(DISTINCT rp.repair_job_id) AS jobs,
                    SUM(CASE WHEN it.txn_type = 'repair_out' THEN -it.quantity * rp.unit_price WHEN it.txn_type = 'repair_return' THEN -it.quantity * rp.unit_price ELSE 0 END) AS billed
               FROM inventory_transactions it
               JOIN spare_parts p ON p.id = it.spare_part_id JOIN spare_part_categories c ON c.id = p.category_id
               JOIN repair_parts rp ON rp.id = it.repair_part_id
              WHERE it.txn_type IN ('repair_out','repair_return') AND it.created_at BETWEEN ? AND ?
              GROUP BY p.id, p.sku, p.name, c.name ORDER BY net_used DESC, p.name",
            $range
        );
        $this->output(['title' => 'Spare parts usage', 'columns' => ['sku' => ['SKU', 'text'], 'name' => ['Part', 'text'], 'category' => ['Category', 'text'],
            'issued' => ['Issued', 'int'], 'returned' => ['Returned', 'int'], 'net_used' => ['Net used', 'int'], 'jobs' => ['Repair jobs', 'int'], 'billed' => ['Billed to customers', 'money']],
            'rows' => $rows, 'totals' => $this->sum($rows, ['issued', 'returned', 'net_used', 'billed']),
            'chart' => ['type' => 'bar', 'label' => 'name', 'series' => ['net_used' => 'Net used'], 'limit' => 10]]);
    }

    public function revenue(): void
    {
        $range = [$this->from . ' 00:00:00', $this->to . ' 23:59:59'];
        $group = query('view') === 'month' ? 'month' : 'day';
        $period = $group === 'month' ? "DATE_FORMAT(p.paid_at, '%Y-%m')" : "DATE_FORMAT(p.paid_at, '%Y-%m-%d')";
        $rows = DB::all(
            "SELECT $period AS period, COUNT(*) AS payments,
                    SUM(CASE WHEN p.method = 'cash' THEN p.amount ELSE 0 END) AS cash,
                    SUM(CASE WHEN p.method = 'mpesa' THEN p.amount ELSE 0 END) AS mpesa,
                    SUM(CASE WHEN p.method = 'bank_transfer' THEN p.amount ELSE 0 END) AS bank,
                    SUM(p.amount) AS total
               FROM payments p WHERE p.is_reversed = 0 AND p.paid_at BETWEEN ? AND ?
              GROUP BY period ORDER BY period",
            $range
        );
        $this->output(['title' => 'Revenue report (payments received)', 'columns' => ['period' => [$group === 'month' ? 'Month' : 'Date', 'text'], 'payments' => ['Payments', 'int'],
            'cash' => ['Cash', 'money'], 'mpesa' => ['M-Pesa', 'money'], 'bank' => ['Bank transfer', 'money'], 'total' => ['Total', 'money']],
            'rows' => $rows, 'totals' => $this->sum($rows, ['payments', 'cash', 'mpesa', 'bank', 'total']),
            'chart' => ['type' => 'line', 'label' => 'period', 'series' => ['total' => 'Revenue']],
            'views' => ['day' => 'Daily', 'month' => 'Monthly'], 'view' => $group,
            'note' => 'Cash basis: money actually received in the period. Reversed payments are excluded.']);
    }

    public function outstanding(): void
    {
        $rows = DB::all(
            "SELECT i.invoice_number, j.reference, c.full_name AS customer, c.phone, s.label AS job_status, i.issued_at,
                    t.total, t.amount_paid, t.balance, DATEDIFF(CURDATE(), i.issued_at) AS age_days
               FROM invoices i JOIN v_invoice_totals t ON t.invoice_id = i.id
               JOIN repair_jobs j ON j.id = i.repair_job_id JOIN repair_statuses s ON s.code = j.status
               JOIN devices d ON d.id = j.device_id JOIN customers c ON c.id = d.customer_id
              WHERE i.is_void = 0 AND t.balance > 0
              ORDER BY i.issued_at"
        );
        $this->output(['title' => 'Outstanding payments', 'dateless' => true, 'columns' => ['invoice_number' => ['Invoice', 'text'], 'reference' => ['Job', 'text'],
            'customer' => ['Customer', 'text'], 'phone' => ['Phone', 'text'], 'job_status' => ['Job status', 'text'], 'issued_at' => ['Issued', 'date'],
            'total' => ['Total', 'money'], 'amount_paid' => ['Paid', 'money'], 'balance' => ['Balance', 'money'], 'age_days' => ['Age (days)', 'int']],
            'rows' => $rows, 'totals' => $this->sum($rows, ['total', 'amount_paid', 'balance']),
            'note' => 'All unpaid and partly paid invoices as at today. Includes devices released on an administrator override.']);
    }

    public function purchases(): void
    {
        $rows = DB::all(
            "SELECT p.purchase_number, p.purchase_date, s.name AS supplier, p.supplier_invoice, p.status,
                    (SELECT COUNT(*) FROM purchase_items WHERE purchase_id = p.id) AS line_count,
                    (SELECT SUM(quantity) FROM purchase_items WHERE purchase_id = p.id) AS units,
                    (SELECT SUM(quantity * unit_cost) FROM purchase_items WHERE purchase_id = p.id) AS total
               FROM purchases p JOIN suppliers s ON s.id = p.supplier_id
              WHERE p.purchase_date BETWEEN ? AND ? AND p.status <> 'cancelled'
              ORDER BY p.purchase_date, p.id",
            [$this->from, $this->to]
        );
        $this->output(['title' => 'Purchases report', 'columns' => ['purchase_number' => ['Purchase', 'text'], 'purchase_date' => ['Date', 'date'], 'supplier' => ['Supplier', 'text'],
            'supplier_invoice' => ['Supplier invoice', 'text'], 'status' => ['Status', 'text'], 'line_count' => ['Lines', 'int'], 'units' => ['Units', 'int'], 'total' => ['Total', 'money']],
            'rows' => $rows, 'totals' => $this->sum($rows, ['line_count', 'units', 'total']), 'note' => 'Cancelled orders are excluded.']);
    }

    // ------------------------------------------------------------------

    private function output(array $report): never
    {
        $report += ['totals' => null, 'chart' => null, 'views' => null, 'view' => null, 'viewParam' => 'view', 'note' => null, 'dateless' => false];
        $report['from'] = $this->from;
        $report['to'] = $this->to;
        $report['period'] = $report['dateless'] ? 'As at ' . fmt_date(date('Y-m-d')) : fmt_date($this->from) . ' – ' . fmt_date($this->to);

        if (query('export') === 'csv') {
            AuditLog::record('report_exported', "Exported \"{$report['title']}\" ({$report['period']}) to CSV", 'report');
            $this->csv($report);
        }
        if (query('print') === '1') {
            $this->view('reports/print', ['title' => $report['title'], 'r' => $report, 'backUrl' => url_with(['print' => null])], 'layouts/print');
            exit;
        }
        $this->view('reports/show', ['title' => $report['title'], 'r' => $report, 'breadcrumbs' => ['Reports' => url('reports'), $report['title'] => null]]);
        exit;
    }

    private function csv(array $r): never
    {
        $name = preg_replace('/[^a-z0-9]+/', '-', strtolower($r['title'])) . '-' . ($r['dateless'] ? date('Y-m-d') : $r['from'] . '_to_' . $r['to']) . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows characters correctly
        fputcsv($out, [setting('business_name') . ' — ' . $r['title'] . ' — ' . $r['period']]);
        fputcsv($out, array_map(fn ($c) => $c[0], $r['columns']));
        foreach ($r['rows'] as $row) {
            $line = [];
            foreach ($r['columns'] as $key => [, $type]) {
                $v = $row[$key] ?? '';
                // Neutralise spreadsheet formulas (CSV injection) in text cells.
                if ($type === 'text' && is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true)) {
                    $v = "'" . $v;
                }
                $line[] = $v;
            }
            fputcsv($out, $line);
        }
        if ($r['totals']) {
            $line = [];
            $first = true;
            foreach ($r['columns'] as $key => $c) {
                $line[] = $first ? 'TOTAL' : ($r['totals'][$key] ?? '');
                $first = false;
            }
            fputcsv($out, $line);
        }
        fclose($out);
        exit;
    }

    private function sum(array $rows, array $keys): array
    {
        $t = [];
        foreach ($keys as $k) {
            $t[$k] = array_sum(array_map(fn ($r) => (float) ($r[$k] ?? 0), $rows));
        }
        return $t;
    }

    private function date(string $value): ?string
    {
        $d = \DateTime::createFromFormat('!Y-m-d', $value);
        return $d && $d->format('Y-m-d') === $value ? $value : null;
    }
}
