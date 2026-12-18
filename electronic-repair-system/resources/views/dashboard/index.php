<?php
$user = auth();
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$card = function (string $label, $value, string $icon, string $tone, ?string $link = null) {
    $tag = $link ? 'a href="' . e($link) . '"' : 'div';
    $end = $link ? 'a' : 'div';
    return "<$tag class=\"stat\"><span class=\"stat-icon tone-$tone\">" . icon($icon) . "</span><div><div class=\"stat-value\">" . e($value) . "</div><div class=\"stat-label\">" . e($label) . "</div></div></$end>";
};
?>
<div class="page-header">
    <div>
        <h1><?= e($greeting . ', ' . explode(' ', $user['full_name'])[0]) ?></h1>
        <p><?= $isTech ? 'Your workshop queue for ' : 'Business overview for ' ?><?= date('l, d F Y') ?></p>
    </div>
    <div class="page-actions">
        <?php if (can('repairs.create')): ?>
            <a class="btn btn-primary" href="<?= url('repairs/create') ?>"><?= icon('plus') ?> New repair job</a>
        <?php endif; ?>
        <?php if (can('customers.manage')): ?>
            <a class="btn btn-light" href="<?= url('customers/create') ?>"><?= icon('user') ?> Register customer</a>
        <?php endif; ?>
        <?php if (can('collections.manage')): ?>
            <a class="btn btn-light" href="<?= url('collections') ?>"><?= icon('check-circle') ?> Collections</a>
        <?php endif; ?>
        <?php if ($isTech): ?>
            <a class="btn btn-light" href="<?= url('inventory') ?>"><?= icon('package') ?> Check parts stock</a>
        <?php endif; ?>
    </div>
</div>

<div class="stat-grid">
    <?php if (!$isTech): ?>
        <?= $card('Customers', number_format($stats['customers']), 'users', 'blue', url('customers')) ?>
        <?= $card('Registered devices', number_format($stats['devices']), 'smartphone', 'indigo', url('devices')) ?>
    <?php endif; ?>
    <?= $card($isTech ? 'My jobs (all time)' : 'Total repair jobs', number_format($stats['jobs_total']), 'tool', 'slate', url('repairs')) ?>
    <?= $card('Received today', number_format($stats['received_today']), 'inbox', 'teal', url('repairs', ['period' => 'today'])) ?>
    <?= $card('Awaiting diagnosis', number_format($stats['awaiting_diag']), 'search', 'blue', url('repairs', ['status' => 'under_diagnosis'])) ?>
    <?= $card('Awaiting approval', number_format($stats['awaiting_approval']), 'clock', 'amber', url('repairs', ['status' => 'awaiting_approval'])) ?>
    <?= $card('Awaiting parts', number_format($stats['awaiting_parts']), 'package', 'orange', url('repairs', ['status' => 'awaiting_parts'])) ?>
    <?= $card('In repair', number_format($stats['in_progress']), 'cpu', 'indigo', url('repairs', ['status' => 'in_repair'])) ?>
    <?= $card('Completed repairs', number_format($stats['completed']), 'check-circle', 'green', url('repairs', ['status' => 'completed'])) ?>
    <?= $card('Awaiting collection', number_format($stats['ready']), 'archive', 'teal', can('collections.view') ? url('collections') : url('repairs', ['status' => 'ready_for_collection'])) ?>
    <?= $card('Low-stock parts', number_format($stats['low_stock']), 'alert', $stats['low_stock'] ? 'red' : 'slate', url('inventory', ['stock' => 'low'])) ?>
    <?php if ($stats['pending_parts'] !== null): ?>
        <?= $card('Part requests to approve', number_format($stats['pending_parts']), 'layers', $stats['pending_parts'] ? 'amber' : 'slate', url('repairs', ['parts' => 'pending'])) ?>
    <?php endif; ?>
    <?php if ($stats['pending_quotes'] !== null): ?>
        <?= $card('Pending quotations', number_format($stats['pending_quotes']), 'file-text', 'amber', url('quotations', ['status' => 'pending'])) ?>
    <?php endif; ?>
    <?php if ($financial): ?>
        <?= $card('Total revenue', money($stats['revenue']), 'dollar', 'green', url('reports/revenue')) ?>
        <?= $card('Revenue this month', money($stats['revenue_month']), 'trending-up', 'teal', url('reports/revenue', ['from' => date('Y-m-01'), 'to' => date('Y-m-d')])) ?>
    <?php endif; ?>
    <?php if ($stats['outstanding'] !== null): ?>
        <?= $card('Outstanding payments', money($stats['outstanding']), 'credit-card', $stats['outstanding'] > 0 ? 'red' : 'slate', can('reports.financial') ? url('reports/outstanding') : url('invoices', ['status' => 'outstanding'])) ?>
    <?php endif; ?>
</div>

<div class="grid grid-main">
    <div class="stack">
        <div class="card">
            <div class="card-header">
                <h2><?= $financial ? 'Repair activity & revenue' : 'Repair activity' ?> — last 6 months</h2>
            </div>
            <div class="card-body"><div class="chart-box"><canvas id="activityChart" aria-label="Repair activity chart"></canvas></div></div>
        </div>

        <div class="card card-flush">
            <div class="card-header">
                <h2><?= $isTech ? 'My job queue' : 'Recent repair jobs' ?></h2>
                <a class="btn btn-light btn-sm" href="<?= url('repairs') ?>">View all</a>
            </div>
            <div class="card-body table-wrap">
                <?php if (!$recentJobs): ?>
                    <div class="empty"><?= icon('inbox') ?><p class="mb-0">No repair jobs yet.</p></div>
                <?php else: ?>
                <table class="table table-responsive">
                    <thead><tr><th>Job</th><th>Device</th><th>Customer</th><th>Technician</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentJobs as $j): ?>
                        <tr>
                            <td><a class="cell-title mono" href="<?= url('repairs/' . $j['id']) ?>"><?= e($j['reference']) ?></a>
                                <div class="cell-sub"><?= e(time_ago($j['received_at'])) ?><?= $j['priority'] === 'urgent' ? ' · <span class="text-danger fw-600">Urgent</span>' : '' ?></div></td>
                            <td><?= e($j['brand'] . ' ' . $j['model']) ?><div class="cell-sub"><?= e($j['category']) ?></div></td>
                            <td><?= e($j['customer_name']) ?></td>
                            <td><?= e($j['technician_name'] ?? 'Unassigned') ?></td>
                            <td><?= status_badge($j['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($recentPayments): ?>
        <div class="card card-flush">
            <div class="card-header"><h2>Recent payments</h2><a class="btn btn-light btn-sm" href="<?= url('payments') ?>">View all</a></div>
            <div class="card-body table-wrap">
                <table class="table table-responsive">
                    <thead><tr><th>Receipt</th><th>Customer</th><th>Method</th><th class="text-right">Amount</th><th>When</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentPayments as $p): ?>
                        <tr class="<?= $p['is_reversed'] ? 'row-muted' : '' ?>">
                            <td><a class="mono" href="<?= url('payments/' . $p['id'] . '/receipt') ?>"><?= e($p['receipt_number']) ?></a><div class="cell-sub"><?= e($p['reference']) ?></div></td>
                            <td><?= e($p['customer_name']) ?></td>
                            <td><?= badge($p['method'], payment_method_label($p['method'])) ?><?= $p['is_reversed'] ? ' ' . badge('reversed') : '' ?></td>
                            <td class="text-right fw-600"><?= money($p['amount']) ?></td>
                            <td class="nowrap"><?= e(time_ago($p['paid_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-header"><h2>Repair status distribution</h2></div>
            <div class="card-body">
                <div class="chart-box" style="height:210px"><canvas id="statusChart" aria-label="Status distribution chart"></canvas></div>
                <ul class="legend-list mt-2">
                    <?php foreach ($statusDistribution as $s): ?>
                        <li><a href="<?= url('repairs', ['status' => $s['code']]) ?>"><?= status_badge($s['code'], $s['label']) ?></a><strong><?= (int) $s['total'] ?></strong></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2>Low-stock alerts</h2><a class="btn btn-light btn-sm" href="<?= url('inventory', ['stock' => 'low']) ?>">Inventory</a></div>
            <div class="card-body">
                <?php if (!$lowStock): ?>
                    <p class="muted mb-0"><?= icon('check-circle', 'icon-sm') ?> All parts are above their re-order level.</p>
                <?php else: ?>
                    <ul class="legend-list">
                        <?php foreach ($lowStock as $p): ?>
                            <li><a href="<?= url('inventory/' . $p['id']) ?>"><?= e($p['name']) ?></a>
                                <span class="<?= (int) $p['quantity_in_stock'] === 0 ? 'text-danger' : 'text-warning' ?> fw-600"><?= (int) $p['quantity_in_stock'] ?> left <small class="muted">(min <?= (int) $p['reorder_level'] ?>)</small></span></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2>Overdue repairs</h2></div>
            <div class="card-body">
                <?php if (!$overdue): ?>
                    <p class="muted mb-0"><?= icon('check-circle', 'icon-sm') ?> No repairs past their promised date.</p>
                <?php else: ?>
                    <ul class="legend-list">
                        <?php foreach ($overdue as $o): ?>
                            <li><a class="mono" href="<?= url('repairs/' . $o['id']) ?>"><?= e($o['reference']) ?></a>
                                <span class="text-danger text-sm"><?= days_since($o['estimated_completion']) ?> day(s) late</span></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$colourMap = ['slate' => '#64748b', 'blue' => '#2563eb', 'amber' => '#d97706', 'orange' => '#ea580c', 'indigo' => '#4f46e5', 'teal' => '#0d9488', 'green' => '#16a34a', 'dark' => '#1e293b', 'red' => '#dc2626'];
$chartData = [
    'months' => array_column($months, 'label'),
    'received' => array_column($months, 'received'),
    'completed' => array_column($months, 'completed'),
    'revenue' => $financial ? array_column($months, 'revenue') : null,
    'statusLabels' => array_column($statusDistribution, 'label'),
    'statusValues' => array_map('intval', array_column($statusDistribution, 'total')),
    'statusColours' => array_map(fn ($c) => $colourMap[$c] ?? '#64748b', array_column($statusDistribution, 'colour')),
];
ob_start(); ?>
<script src="<?= asset('vendor/chart.umd.min.js') ?>"></script>
<script>
(function () {
  if (typeof Chart === 'undefined') return;
  const d = <?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
  Chart.defaults.color = '#64748b';
  const datasets = [
    { type: 'bar', label: 'Received', data: d.received, backgroundColor: '#93b4f5', borderRadius: 4, yAxisID: 'y' },
    { type: 'bar', label: 'Completed', data: d.completed, backgroundColor: '#0d9488', borderRadius: 4, yAxisID: 'y' },
  ];
  const scales = { y: { beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Jobs' }, grid: { color: '#eef1f6' } }, x: { grid: { display: false } } };
  if (d.revenue) {
    datasets.push({ type: 'line', label: 'Revenue (KES)', data: d.revenue, borderColor: '#1d4ed8', backgroundColor: '#1d4ed8', tension: .3, yAxisID: 'y1' });
    scales.y1 = { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Revenue' } };
  }
  new Chart(document.getElementById('activityChart'), {
    data: { labels: d.months, datasets },
    options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom' } }, scales },
  });
  const total = d.statusValues.reduce((a, b) => a + b, 0);
  new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: { labels: d.statusLabels, datasets: [{ data: total ? d.statusValues : [1], backgroundColor: total ? d.statusColours : ['#e2e8f0'], borderWidth: 0 }] },
    options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false }, tooltip: { enabled: total > 0 } } },
  });
})();
</script>
<?php App\Core\View::section('scripts', ob_get_clean()); ?>
