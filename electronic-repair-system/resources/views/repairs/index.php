<div class="page-header">
    <div>
        <h1><?= $isTech ? 'My repair jobs' : 'Repair jobs' ?></h1>
        <p><?= $isTech ? 'Jobs assigned to you. Open a job to record the diagnosis, parts and progress.' : 'Every device booked in for repair, with its current status.' ?></p>
    </div>
    <div class="page-actions">
        <?php if (can('repairs.create')): ?><a class="btn btn-primary" href="<?= url('repairs/create') ?>"><?= icon('plus') ?> New repair job</a><?php endif; ?>
    </div>
</div>

<?php if ($isTech): ?>
    <div class="tabs">
        <a class="<?= query('scope') !== 'history' ? 'active' : '' ?>" href="<?= url('repairs') ?>">Current queue</a>
        <a class="<?= query('scope') === 'history' ? 'active' : '' ?>" href="<?= url('repairs', ['scope' => 'history']) ?>">My repair history</a>
    </div>
<?php endif; ?>

<div class="card card-flush">
    <form class="filters" method="get" action="<?= url('repairs') ?>">
        <?php if ($isTech && query('scope')): ?><input type="hidden" name="scope" value="<?= e(query('scope')) ?>"><?php endif; ?>
        <div class="form-group grow"><label for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e(query('q')) ?>" placeholder="Job no., customer, phone, IMEI, model, fault"></div>
        <div class="form-group"><label for="status">Status</label>
            <select class="form-control" id="status" name="status" data-autosubmit>
                <option value="">All statuses</option>
                <option value="open"<?= selected(query('status'), 'open') ?>>All open jobs</option>
                <?php foreach ($statuses as $code => $s): ?><option value="<?= e($code) ?>"<?= selected(query('status'), $code) ?>><?= e($s['label']) ?></option><?php endforeach; ?>
            </select></div>
        <?php if (!$isTech): ?>
        <div class="form-group"><label for="technician">Technician</label>
            <select class="form-control" id="technician" name="technician" data-autosubmit>
                <option value="">Anyone</option>
                <option value="none"<?= selected(query('technician'), 'none') ?>>Unassigned</option>
                <?php foreach ($technicians as $t): ?><option value="<?= $t['id'] ?>"<?= selected(query('technician'), $t['id']) ?>><?= e($t['full_name']) ?></option><?php endforeach; ?>
            </select></div>
        <?php endif; ?>
        <div class="form-group"><label for="category">Device</label>
            <select class="form-control" id="category" name="category" data-autosubmit>
                <option value="">All types</option>
                <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"<?= selected(query('category'), $c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            </select></div>
        <div class="form-group"><label for="period">Received</label>
            <select class="form-control" id="period" name="period" data-autosubmit>
                <option value="">Any time</option>
                <option value="today"<?= selected(query('period'), 'today') ?>>Today</option>
                <option value="week"<?= selected(query('period'), 'week') ?>>Last 7 days</option>
                <option value="month"<?= selected(query('period'), 'month') ?>>This month</option>
            </select></div>
        <div class="form-group"><label for="priority">Priority</label>
            <select class="form-control" id="priority" name="priority" data-autosubmit>
                <option value="">Any</option>
                <?php foreach (['urgent', 'high', 'normal', 'low'] as $p): ?><option value="<?= $p ?>"<?= selected(query('priority'), $p) ?>><?= ucfirst($p) ?></option><?php endforeach; ?>
            </select></div>
        <button class="btn btn-light" type="submit"><?= icon('filter') ?> Filter</button>
        <?php if (array_diff_key($_GET, ['route' => 1, 'page' => 1, 'scope' => 1])): ?><a class="btn btn-ghost" href="<?= url('repairs', $isTech ? ['scope' => query('scope')] : []) ?>">Clear</a><?php endif; ?>
    </form>
    <?php if (query('parts') === 'pending'): ?>
        <div class="alert alert-warning" style="margin:1rem 1.15rem 0"><?= icon('layers') ?><div>Showing jobs with spare-part requests waiting for approval. <a href="<?= url('repairs') ?>">Show all</a></div></div>
    <?php endif; ?>
    <div class="card-body table-wrap">
        <?php if (!$page->items): ?>
            <div class="empty"><?= icon('tool') ?><p class="mb-0">No repair jobs match these filters.</p></div>
        <?php else: ?>
        <table class="table table-responsive">
            <thead><tr><th>Job</th><th>Device</th><th>Customer</th><th>Fault</th><?php if (!$isTech): ?><th>Technician</th><?php endif; ?><th>Due</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($page->items as $j):
                $late = $j['is_open'] && $j['estimated_completion'] && $j['estimated_completion'] < date('Y-m-d') && !in_array($j['status'], ['completed', 'ready_for_collection'], true); ?>
                <tr class="<?= !$j['is_open'] ? 'row-muted' : ($late ? 'row-warning' : '') ?>">
                    <td><a class="mono cell-title" href="<?= url('repairs/' . $j['id']) ?>"><?= e($j['reference']) ?></a>
                        <div class="cell-sub"><?= fmt_date($j['received_at']) ?> <?= in_array($j['priority'], ['urgent', 'high'], true) ? badge($j['priority']) : '' ?></div></td>
                    <td><?= e($j['brand'] . ' ' . $j['model']) ?><div class="cell-sub"><?= e($j['category']) ?></div></td>
                    <td><?= e($j['customer_name']) ?><div class="cell-sub"><?= e($j['customer_phone']) ?></div></td>
                    <td><?= e(mb_strimwidth($j['reported_fault'], 0, 55, '…')) ?></td>
                    <?php if (!$isTech): ?><td><?= $j['technician_name'] ? e($j['technician_name']) : '<span class="text-warning">Unassigned</span>' ?></td><?php endif; ?>
                    <td class="nowrap <?= $late ? 'text-danger fw-600' : '' ?>"><?= fmt_date($j['estimated_completion']) ?></td>
                    <td><?= status_badge($j['status']) ?><?= $j['pending_parts'] ? '<div class="cell-sub text-warning">' . (int) $j['pending_parts'] . ' part request(s)</div>' : '' ?></td>
                    <td class="actions"><a class="btn btn-light btn-sm" href="<?= url('repairs/' . $j['id']) ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php App\Core\View::partial('partials/pagination', ['p' => $page]); ?>
</div>
