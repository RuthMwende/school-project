<div class="page-header">
    <div><h1>Stock movements</h1><p>The stock ledger: every quantity that entered or left the store, and why.</p></div>
</div>
<div class="card card-flush">
    <form class="filters" method="get" action="<?= url('stock-movements') ?>">
        <div class="form-group grow"><label for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e(query('q')) ?>" placeholder="Part name, SKU or note"></div>
        <div class="form-group"><label for="type">Type</label>
            <select class="form-control" id="type" name="type" data-autosubmit>
                <option value="">All types</option>
                <?php foreach (['purchase_in' => 'Purchase received', 'repair_out' => 'Used on repair', 'repair_return' => 'Returned from repair', 'adjustment_in' => 'Adjustment (+)', 'adjustment_out' => 'Adjustment (−)', 'opening_stock' => 'Opening stock'] as $k => $l): ?>
                    <option value="<?= $k ?>"<?= selected(query('type'), $k) ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="form-group"><label for="from">From</label><input class="form-control" type="date" id="from" name="from" value="<?= e(query('from')) ?>"></div>
        <div class="form-group"><label for="to">To</label><input class="form-control" type="date" id="to" name="to" value="<?= e(query('to')) ?>"></div>
        <button class="btn btn-light" type="submit"><?= icon('filter') ?> Filter</button>
    </form>
    <div class="card-body table-wrap">
        <?php if (!$page->items): ?><div class="empty"><?= icon('layers') ?><p class="mb-0">No stock movements found.</p></div><?php else: ?>
        <table class="table table-sm table-responsive">
            <thead><tr><th>Date</th><th>Part</th><th>Type</th><th class="text-center">Qty</th><th class="text-center">Balance</th><th>Reference / notes</th><th>By</th></tr></thead>
            <tbody><?php $showPart = true; foreach ($page->items as $m) { require VIEW_PATH . '/inventory/_movement_row.php'; } ?></tbody>
        </table>
        <?php endif; ?>
    </div>
    <?php App\Core\View::partial('partials/pagination', ['p' => $page]); ?>
</div>
