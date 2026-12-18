<?php $expired = $q['status'] === 'pending' && $q['valid_until'] < date('Y-m-d'); ?>
<div class="page-header">
    <div>
        <h1><span class="mono"><?= e($q['quotation_number']) ?></span> <?= badge($q['status']) ?> <?= $expired ? badge('urgent', 'Expired') : '' ?></h1>
        <p>For job <a class="mono" href="<?= url('repairs/' . $q['job_id']) ?>"><?= e($q['reference']) ?></a> · issued <?= fmt_datetime($q['issued_at']) ?> by <?= e($q['issued_by_name']) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="<?= url('quotations/' . $q['id'] . '/print') ?>"><?= icon('printer') ?> Print</a>
        <a class="btn btn-light" href="<?= url('repairs/' . $q['job_id']) ?>"><?= icon('tool') ?> Repair job</a>
    </div>
</div>

<div class="grid grid-main">
    <div class="card card-flush">
        <div class="card-header"><h2>Proposed work</h2></div>
        <div class="card-body">
            <p style="padding:1rem 1.15rem 0"><?= nl2br(e($q['description'])) ?></p>
            <div class="table-wrap">
            <table class="table table-responsive">
                <thead><tr><th>Type</th><th>Description</th><th class="text-center">Qty</th><th class="text-right">Unit price</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td><?= e(ucfirst($it['item_type'])) ?></td>
                        <td><?= e($it['description']) ?><?php if ($it['sku']): ?><div class="cell-sub mono"><?= e($it['sku']) ?> · <?= (int) $it['quantity_in_stock'] ?> in stock</div><?php endif; ?></td>
                        <td class="text-center"><?= (int) $it['quantity'] ?></td>
                        <td class="text-right"><?= money($it['unit_price']) ?></td>
                        <td class="text-right"><?= money($it['quantity'] * $it['unit_price']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><td colspan="4" class="text-right">Total</td><td class="text-right"><?= money($q['total']) ?></td></tr></tfoot>
            </table>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-header"><h2>Customer</h2></div>
            <div class="card-body">
                <dl class="dl">
                    <dt>Name</dt><dd><a href="<?= url('customers/' . $q['customer_id']) ?>"><?= e($q['customer_name']) ?></a></dd>
                    <dt>Phone</dt><dd><a href="tel:<?= e($q['customer_phone']) ?>"><?= e($q['customer_phone']) ?></a></dd>
                    <dt>Device</dt><dd><?= e($q['category'] . ': ' . $q['brand'] . ' ' . $q['model']) ?></dd>
                    <dt>Valid until</dt><dd class="<?= $expired ? 'text-danger' : '' ?>"><?= fmt_date($q['valid_until']) ?></dd>
                </dl>
            </div>
        </div>

        <?php if ($q['status'] === 'pending' && can('quotations.manage')): ?>
        <div class="card">
            <div class="card-header"><h2>Record customer's answer</h2></div>
            <div class="card-body">
                <?php if ($expired): ?>
                    <div class="alert alert-warning"><?= icon('clock') ?><div>This quotation has expired and cannot be approved. Record a rejection and prepare a new quotation with current prices.</div></div>
                <?php elseif (!$partsAvailable): ?>
                    <div class="alert alert-info"><?= icon('package') ?><div>Some quoted parts are not in stock. On approval the job will move to <strong>Awaiting Spare Parts</strong>.</div></div>
                <?php endif; ?>
                <form method="post" action="<?= url('quotations/' . $q['id'] . '/respond') ?>">
                    <?= csrf_field() ?>
                    <div class="form-group mb-2">
                        <label for="method">How did the customer respond? <span class="req">*</span></label>
                        <select class="form-control" id="method" name="method" required>
                            <option value="in_person">In person</option><option value="phone_call">Phone call</option><option value="sms">SMS</option><option value="whatsapp">WhatsApp</option><option value="email">Email</option>
                        </select>
                    </div>
                    <div class="form-group mb-2">
                        <label for="notes">Notes</label>
                        <input class="form-control" id="notes" name="notes" maxlength="255" placeholder="e.g. Approved by phone at 10:15">
                    </div>
                    <div class="grid grid-2" style="gap:.5rem">
                        <button class="btn btn-danger" type="submit" name="decision" value="rejected"><?= icon('x') ?> Rejected</button>
                        <button class="btn btn-success" type="submit" name="decision" value="approved"<?= $expired ? ' disabled' : '' ?>><?= icon('check') ?> Approved</button>
                    </div>
                </form>
            </div>
        </div>
        <?php elseif ($q['status'] !== 'pending'): ?>
        <div class="card">
            <div class="card-header"><h2>Customer's answer</h2></div>
            <div class="card-body">
                <dl class="dl">
                    <dt>Decision</dt><dd><?= badge($q['status']) ?></dd>
                    <dt>Method</dt><dd><?= e(ucwords(str_replace('_', ' ', (string) $q['response_method']))) ?></dd>
                    <dt>Recorded</dt><dd><?= fmt_datetime($q['responded_at']) ?> by <?= e($q['responded_by_name']) ?></dd>
                    <?php if ($q['response_notes']): ?><dt>Notes</dt><dd><?= e($q['response_notes']) ?></dd><?php endif; ?>
                </dl>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
