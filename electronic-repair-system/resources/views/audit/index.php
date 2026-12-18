<?php
$links = ['repair_job' => 'repairs', 'customer' => 'customers', 'device' => 'devices', 'invoice' => 'invoices', 'quotation' => 'quotations',
          'spare_part' => 'inventory', 'purchase' => 'purchases', 'supplier' => 'suppliers'];
$danger = ['login_failed', 'payment_reversed', 'invoice_voided', 'collection_override', 'status_override', 'user_deactivated', 'stock_adjusted', 'invoice_discount'];
?>
<div class="page-header">
    <div><h1>Audit log</h1><p>Who did what and when. Entries cannot be edited or deleted.</p></div>
</div>
<div class="card card-flush">
    <form class="filters" method="get" action="<?= url('audit-logs') ?>">
        <div class="form-group grow"><label for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e(query('q')) ?>" placeholder="Job number, receipt, username…"></div>
        <div class="form-group"><label for="user">User</label>
            <select class="form-control" id="user" name="user"><option value="">Everyone</option>
                <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>"<?= selected(query('user'), $u['id']) ?>><?= e($u['full_name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label for="action">Action</label>
            <select class="form-control" id="action" name="action"><option value="">All actions</option>
                <?php foreach ($actions as $a): ?><option value="<?= e($a) ?>"<?= selected(query('action'), $a) ?>><?= e(str_replace('_', ' ', $a)) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label for="from">From</label><input class="form-control" type="date" id="from" name="from" value="<?= e(query('from')) ?>"></div>
        <div class="form-group"><label for="to">To</label><input class="form-control" type="date" id="to" name="to" value="<?= e(query('to')) ?>"></div>
        <button class="btn btn-light" type="submit"><?= icon('filter') ?> Filter</button>
    </form>
    <div class="card-body table-wrap">
        <?php if (!$page->items): ?><div class="empty"><?= icon('shield') ?><p class="mb-0">No entries.</p></div><?php else: ?>
        <table class="table table-sm table-responsive">
            <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th><th>IP address</th></tr></thead>
            <tbody>
            <?php foreach ($page->items as $a): ?>
                <tr class="<?= in_array($a['action'], $danger, true) ? 'row-warning' : '' ?>">
                    <td class="nowrap"><?= fmt_datetime($a['created_at']) ?></td>
                    <td><?= $a['user_name'] ? e($a['user_name']) : '<span class="muted">—</span>' ?></td>
                    <td><code class="text-xs"><?= e($a['action']) ?></code></td>
                    <td class="text-sm"><?= e($a['description']) ?>
                        <?php if ($a['entity_id'] && isset($links[$a['entity_type']])): ?> <a class="text-xs" href="<?= url($links[$a['entity_type']] . '/' . $a['entity_id']) ?>">open</a><?php endif; ?></td>
                    <td class="mono text-xs"><?= e($a['ip_address'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php App\Core\View::partial('partials/pagination', ['p' => $page]); ?>
</div>
