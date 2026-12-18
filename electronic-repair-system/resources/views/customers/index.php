<div class="page-header">
    <div><h1>Customers</h1><p>Everyone who has brought a device to the shop.</p></div>
    <div class="page-actions">
        <?php if (can('customers.manage')): ?><a class="btn btn-primary" href="<?= url('customers/create') ?>"><?= icon('plus') ?> Register customer</a><?php endif; ?>
    </div>
</div>

<div class="card card-flush">
    <form class="filters" method="get" action="<?= url('customers') ?>">
        <div class="form-group grow"><label for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e(query('q')) ?>" placeholder="Name, phone, email or customer no."></div>
        <div class="form-group"><label for="status">Status</label>
            <select class="form-control" id="status" name="status" data-autosubmit>
                <option value="active"<?= selected(query('status', 'active'), 'active') ?>>Active</option>
                <option value="archived"<?= selected(query('status'), 'archived') ?>>Archived</option>
                <option value="all"<?= selected(query('status'), 'all') ?>>All</option>
            </select></div>
        <div class="form-group"><label for="balance">Balance</label>
            <select class="form-control" id="balance" name="balance" data-autosubmit>
                <option value="">Any</option>
                <option value="outstanding"<?= selected(query('balance'), 'outstanding') ?>>Owes money</option>
            </select></div>
        <div class="form-group"><label for="sort">Sort</label>
            <select class="form-control" id="sort" name="sort" data-autosubmit>
                <option value="newest"<?= selected(query('sort', 'newest'), 'newest') ?>>Newest first</option>
                <option value="oldest"<?= selected(query('sort'), 'oldest') ?>>Oldest first</option>
                <option value="name"<?= selected(query('sort'), 'name') ?>>Name A–Z</option>
            </select></div>
        <button class="btn btn-light" type="submit"><?= icon('search') ?> Search</button>
    </form>
    <div class="card-body table-wrap">
        <?php if (!$page->items): ?>
            <div class="empty"><?= icon('users') ?><p>No customers found.</p></div>
        <?php else: ?>
        <table class="table table-responsive">
            <thead><tr><th>Customer</th><th>Phone</th><th>Email</th><th class="text-center">Devices</th><th class="text-center">Repairs</th><th class="text-right">Balance</th><th>Registered</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($page->items as $c): ?>
                <tr class="<?= $c['is_archived'] ? 'row-muted' : '' ?>">
                    <td><a class="cell-title" href="<?= url('customers/' . $c['id']) ?>"><?= e($c['full_name']) ?></a>
                        <div class="cell-sub mono"><?= e($c['customer_code']) ?><?= $c['is_archived'] ? ' · archived' : '' ?></div></td>
                    <td class="nowrap"><?= e($c['phone']) ?></td>
                    <td><?= e($c['email'] ?: '—') ?></td>
                    <td class="text-center"><?= (int) $c['device_count'] ?></td>
                    <td class="text-center"><?= (int) $c['job_count'] ?></td>
                    <td class="text-right <?= $c['balance'] > 0 ? 'text-danger fw-600' : 'muted' ?>"><?= $c['balance'] > 0 ? money($c['balance']) : '—' ?></td>
                    <td class="nowrap"><?= fmt_date($c['created_at']) ?></td>
                    <td class="actions">
                        <a class="btn btn-light btn-sm" href="<?= url('customers/' . $c['id']) ?>" title="View"><?= icon('eye') ?></a>
                        <?php if (can('customers.manage')): ?><a class="btn btn-light btn-sm" href="<?= url('customers/' . $c['id'] . '/edit') ?>" title="Edit"><?= icon('edit') ?></a><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php App\Core\View::partial('partials/pagination', ['p' => $page]); ?>
</div>
