<?php
$groups = [
    'Repairs' => [
        ['reports/repairs', ['view' => 'day'], 'Daily repairs', 'Jobs received, completed and collected per day.', 'calendar', 'reports.view'],
        ['reports/repairs', ['view' => 'week'], 'Weekly repairs', 'The same figures grouped by ISO week.', 'calendar', 'reports.view'],
        ['reports/repairs', ['view' => 'month'], 'Monthly repairs', 'Month-by-month repair volumes.', 'calendar', 'reports.view'],
        ['reports/repairs', ['view' => 'status'], 'Repairs by status', 'How many jobs are at each stage.', 'pie', 'reports.view'],
        ['reports/repairs', ['view' => 'category'], 'Device categories', 'Phones vs tablets vs laptops vs desktops, with turnaround time.', 'smartphone', 'reports.view'],
        ['reports/repairs', ['view' => 'overdue'], 'Pending & overdue repairs', 'Open jobs today, latest first.', 'clock', 'reports.view'],
        ['reports/technicians', [], 'Technician performance', 'Jobs assigned and completed, average turnaround, overdue work.', 'user-check', 'reports.view'],
        ['reports/customers', [], 'Customer repair history', 'Repeat customers, amounts invoiced and owed.', 'users', 'reports.view'],
    ],
    'Stock' => [
        ['reports/inventory', [], 'Inventory stock', 'Current stock levels and value.', 'package', 'reports.view'],
        ['reports/inventory', ['stock' => 'low'], 'Low stock', 'Parts at or below their re-order level.', 'alert', 'reports.view'],
        ['reports/parts-usage', [], 'Spare parts usage', 'Parts issued to repairs, returns and amounts billed.', 'layers', 'reports.view'],
    ],
    'Finance' => [
        ['reports/revenue', [], 'Revenue', 'Payments received by day or month and by method.', 'trending-up', 'reports.financial'],
        ['reports/outstanding', [], 'Outstanding payments', 'Unpaid and partly paid invoices with their age.', 'dollar', 'reports.financial'],
        ['reports/purchases', [], 'Purchases', 'Spare parts bought from suppliers.', 'cart', 'reports.financial'],
    ],
];
?>
<div class="page-header"><div><h1>Reports</h1><p>Each report can be filtered by date, printed or exported to Excel (CSV).</p></div></div>
<?php foreach ($groups as $group => $reports):
    $visible = array_filter($reports, fn ($r) => can($r[5]));
    if (!$visible) continue; ?>
    <h2 class="section-title"><?= e($group) ?></h2>
    <div class="report-grid mb-3">
        <?php foreach ($visible as [$path, $q, $title, $desc, $icon]): ?>
            <a class="card report-card" href="<?= url($path, $q) ?>">
                <span class="stat-icon tone-blue"><?= icon($icon) ?></span>
                <div><strong><?= e($title) ?></strong><p class="muted text-sm mb-0"><?= e($desc) ?></p></div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
