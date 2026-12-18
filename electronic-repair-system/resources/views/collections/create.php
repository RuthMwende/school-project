<?php $j = $job; $statusOk = in_array($j['status'], App\Models\RepairJob::COLLECTABLE, true); ?>
<div class="page-header">
    <div><h1>Release device · <span class="mono"><?= e($j['reference']) ?></span></h1>
        <p><?= e($j['category'] . ': ' . $j['brand'] . ' ' . $j['model']) ?> · owner <?= e($j['customer_name']) ?> (<?= e($j['customer_phone']) ?>)</p></div>
</div>

<div class="grid grid-main">
    <form class="card" method="post" action="<?= url('repairs/' . $j['id'] . '/collect') ?>">
        <?= csrf_field() ?>
        <div class="card-header"><h2>Who is collecting?</h2></div>
        <div class="card-body">
            <?php if ($blockers): ?>
                <div class="alert alert-<?= $statusOk ? 'warning' : 'danger' ?>"><?= icon('alert') ?><div><strong>This device cannot be released yet:</strong>
                    <ul style="margin:.3rem 0 0;padding-left:1.1rem"><?php foreach ($blockers as $b): ?><li><?= e($b) ?></li><?php endforeach; ?></ul></div></div>
            <?php else: ?>
                <div class="alert alert-success"><?= icon('check-circle') ?><div>All checks passed. Confirm the collector's details and hand over the device<?= $j['accessories'] ? ' with: <strong>' . e($j['accessories']) . '</strong>' : '' ?>.</div></div>
            <?php endif; ?>

            <?php if ($statusOk): ?>
            <div class="form-grid">
                <div class="form-group span-2">
                    <input type="hidden" name="is_owner" value="0">
                    <label class="check"><input type="checkbox" name="is_owner" value="1"<?= checked(old('is_owner', '1')) ?> id="is_owner"> The owner (<?= e($j['customer_name']) ?>) is collecting</label>
                </div>
                <div class="form-group">
                    <label for="collector_name">Collector's name <span class="req">*</span></label>
                    <input class="form-control<?= has_error('collector_name') ?>" id="collector_name" name="collector_name" required minlength="3" maxlength="100" value="<?= e(old('collector_name', $j['customer_name'])) ?>">
                    <?= field_error('collector_name') ?>
                </div>
                <div class="form-group">
                    <label for="collector_id_number">ID / passport number</label>
                    <input class="form-control<?= has_error('collector_id_number') ?>" id="collector_id_number" name="collector_id_number" maxlength="30" value="<?= e(old('collector_id_number')) ?>">
                    <span class="help">Required if someone else collects on the owner's behalf.</span>
                    <?= field_error('collector_id_number') ?>
                </div>
                <div class="form-group">
                    <label for="collector_phone">Collector's phone</label>
                    <input class="form-control<?= has_error('collector_phone') ?>" id="collector_phone" name="collector_phone" maxlength="16" data-phone value="<?= e(old('collector_phone')) ?>">
                    <?= field_error('collector_phone') ?>
                </div>
                <div class="form-group">
                    <label for="notes">Notes</label>
                    <input class="form-control" id="notes" name="notes" maxlength="255" value="<?= e(old('notes')) ?>" placeholder="e.g. Customer tested the device and was satisfied">
                </div>
                <?php if ($blockers && can('collections.override')): ?>
                    <div class="fieldset-title">Administrator override</div>
                    <div class="form-group span-2">
                        <input type="hidden" name="override" value="0">
                        <label class="check"><input type="checkbox" name="override" value="1"> Release anyway (recorded in the audit log)</label>
                    </div>
                    <div class="form-group span-2">
                        <label for="override_reason">Reason for override</label>
                        <input class="form-control<?= has_error('override_reason') ?>" id="override_reason" name="override_reason" maxlength="255" value="<?= e(old('override_reason')) ?>" placeholder="e.g. Corporate client, will pay by end of month (approved by owner)">
                        <?= field_error('override_reason') ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <div class="card-footer form-actions">
            <a class="btn btn-light" href="<?= url('repairs/' . $j['id']) ?>">Back to job</a>
            <?php if ($statusOk && (!$blockers || can('collections.override'))): ?>
                <button class="btn btn-success" type="submit"><?= icon('check-circle') ?> Release device</button>
            <?php endif; ?>
        </div>
    </form>

    <div class="card">
        <div class="card-header"><h2>Billing</h2><?= $invoice ? badge($invoice['payment_status']) : '' ?></div>
        <div class="card-body">
            <?php if ($invoice): ?>
                <div class="summary-box">
                    <div class="summary-row"><span>Invoice</span><a class="mono" href="<?= url('invoices/' . $invoice['id']) ?>"><?= e($invoice['invoice_number']) ?></a></div>
                    <div class="summary-row total"><span>Total</span><span><?= money($invoice['total']) ?></span></div>
                    <div class="summary-row"><span>Paid</span><span class="text-success"><?= money($invoice['amount_paid']) ?></span></div>
                    <div class="summary-row <?= $invoice['balance'] > 0 ? 'balance' : '' ?>"><span>Balance</span><span><?= money($invoice['balance']) ?></span></div>
                </div>
                <?php if ($invoice['balance'] > 0 && can('payments.record')): ?>
                    <a class="btn btn-success btn-block mt-2" href="<?= url('invoices/' . $invoice['id']) ?>#payment"><?= icon('credit-card') ?> Take payment</a>
                <?php endif; ?>
            <?php else: ?>
                <p class="muted mb-0"><?= $j['status'] === 'cancelled' ? 'Cancelled job — no invoice (unless a diagnosis fee was charged).' : 'No invoice yet.' ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
