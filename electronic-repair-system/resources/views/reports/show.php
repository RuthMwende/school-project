<div class="page-header">
    <div><h1><?= e($r['title']) ?></h1><p><?= e($r['period']) ?><?= $r['note'] ? ' · ' . e($r['note']) : '' ?></p></div>
    <div class="page-actions">
        <a class="btn btn-light" href="<?= url_with(['print' => '1']) ?>"><?= icon('printer') ?> Print</a>
        <a class="btn btn-light" href="<?= url_with(['export' => 'csv']) ?>"><?= icon('download') ?> Export CSV</a>
    </div>
</div>

<?php if ($r['views']): ?>
<div class="tabs">
    <?php foreach ($r['views'] as $k => $l): ?>
        <a class="<?= $r['view'] === $k ? 'active' : '' ?>" href="<?= url_with([$r['viewParam'] => $k]) ?>"><?= e($l) ?></a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card card-flush">
    <?php if (!$r['dateless']): ?>
    <form class="filters" method="get" action="<?= url($_GET['route'] ?? 'reports') ?>">
        <?php if ($r['views']): ?><input type="hidden" name="<?= e($r['viewParam']) ?>" value="<?= e($r['view']) ?>"><?php endif; ?>
        <div class="form-group"><label for="from">From</label><input class="form-control" type="date" id="from" name="from" value="<?= e($r['from']) ?>" max="<?= date('Y-m-d') ?>"></div>
        <div class="form-group"><label for="to">To</label><input class="form-control" type="date" id="to" name="to" value="<?= e($r['to']) ?>" max="<?= date('Y-m-d') ?>"></div>
        <div class="form-group"><label>&nbsp;</label><div class="btn-row">
            <a class="btn btn-ghost btn-sm" href="<?= url_with(['from' => date('Y-m-d'), 'to' => date('Y-m-d')]) ?>">Today</a>
            <a class="btn btn-ghost btn-sm" href="<?= url_with(['from' => date('Y-m-d', strtotime('monday this week')), 'to' => date('Y-m-d')]) ?>">This week</a>
            <a class="btn btn-ghost btn-sm" href="<?= url_with(['from' => date('Y-m-01'), 'to' => date('Y-m-d')]) ?>">This month</a>
            <a class="btn btn-ghost btn-sm" href="<?= url_with(['from' => date('Y-01-01'), 'to' => date('Y-m-d')]) ?>">This year</a>
        </div></div>
        <button class="btn btn-primary" type="submit"><?= icon('filter') ?> Apply</button>
    </form>
    <?php endif; ?>

    <?php if ($r['chart'] && $r['rows']): ?>
        <div class="card-body"><div class="chart-box"><canvas id="reportChart" aria-label="<?= e($r['title']) ?> chart"></canvas></div></div>
    <?php endif; ?>

    <div class="card-body table-wrap">
        <?php require VIEW_PATH . '/reports/_table.php'; ?>
    </div>
</div>

<?php if ($r['chart'] && $r['rows']):
    $c = $r['chart'];
    $rows = array_slice($r['rows'], 0, $c['limit'] ?? 60);
    $chart = [
        'type' => $c['type'],
        'labels' => array_map(fn ($x) => (string) $x[$c['label']], $rows),
        'series' => array_map(fn ($key, $label) => ['label' => $label, 'data' => array_map(fn ($x) => (float) $x[$key], $rows)], array_keys($c['series']), $c['series']),
    ];
    ob_start(); ?>
<script src="<?= asset('vendor/chart.umd.min.js') ?>"></script>
<script>
(function () {
  if (typeof Chart === 'undefined') return;
  const c = <?= json_encode($chart, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const palette = ['#2563eb', '#0d9488', '#d97706', '#dc2626', '#4f46e5', '#16a34a', '#64748b', '#ea580c', '#1e293b'];
  Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
  Chart.defaults.color = '#64748b';
  const round = c.type === 'doughnut';
  new Chart(document.getElementById('reportChart'), {
    type: c.type,
    data: {
      labels: c.labels,
      datasets: c.series.map((s, i) => ({
        label: s.label, data: s.data, borderRadius: 4, tension: .3,
        backgroundColor: round ? palette : palette[i], borderColor: round ? '#fff' : palette[i],
      })),
    },
    options: {
      maintainAspectRatio: false,
      plugins: { legend: { position: round ? 'right' : 'bottom' } },
      scales: round ? {} : { y: { beginAtZero: true, grid: { color: '#eef1f6' } }, x: { grid: { display: false } } },
    },
  });
})();
</script>
<?php App\Core\View::section('scripts', ob_get_clean()); endif; ?>
