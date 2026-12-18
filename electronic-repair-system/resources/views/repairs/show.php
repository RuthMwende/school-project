<?php
/**
 * Repair job details page — the hub of the workflow.
 * Every button here posts to a route that re-checks permission and business rules on the server.
 */
$j = $job;
$isOpen = (int) $statuses[$j['status']]['is_open'] === 1;
$isTech = $actor['role'] === 'technician';
$currentOrder = (int) $statuses[$j['status']]['sort_order'];
$steps = ['received', 'under_diagnosis', 'awaiting_approval', 'awaiting_parts', 'in_repair', 'completed', 'ready_for_collection', 'collected'];
$approvedQuote = array_values(array_filter($quotations, fn ($q) => $q['status'] === 'approved'))[0] ?? null;
$pendingQuote = array_values(array_filter($quotations, fn ($q) => $q['status'] === 'pending'))[0] ?? null;
$late = $isOpen && $j['estimated_completion'] && $j['estimated_completion'] < date('Y-m-d') && !in_array($j['status'], ['completed', 'ready_for_collection'], true);
?>
<div class="page-header">
    <div>
        <h1><span class="mono"><?= e($j['reference']) ?></span> <?= status_badge($j['status']) ?> <?= $j['priority'] !== 'normal' ? badge($j['priority'], ucfirst($j['priority']) . ' priority') : '' ?></h1>
        <p><?= e($j['category'] . ' · ' . $j['brand'] . ' ' . $j['model']) ?> · received <?= fmt_datetime($j['received_at']) ?> by <?= e($j['created_by_name']) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-light" href="<?= url('repairs/' . $j['id'] . '/job-card') ?>"><?= icon('printer') ?> Job card</a>
        <?php if ($isOpen && can('repairs.edit')): ?>
            <a class="btn btn-light" href="<?= url('repairs/' . $j['id'] . '/edit') ?>"><?= icon('edit') ?> Edit intake</a>
        <?php endif; ?>
        <?php if ($canWork && can('repairs.diagnose') && in_array($j['status'], App\Models\RepairJob::WORKABLE, true)): ?>
            <a class="btn <?= in_array($j['status'], ['received', 'under_diagnosis'], true) ? 'btn-primary' : 'btn-light' ?>" href="<?= url('repairs/' . $j['id'] . '/diagnosis') ?>"><?= icon('search') ?> Record diagnosis</a>
        <?php endif; ?>
        <?php if (can('quotations.manage') && !$approvedQuote && !$pendingQuote && $diagnostics && in_array($j['status'], ['under_diagnosis', 'awaiting_approval', 'awaiting_parts'], true)): ?>
            <a class="btn btn-primary" href="<?= url('repairs/' . $j['id'] . '/quotations/create') ?>"><?= icon('file-text') ?> Prepare quotation</a>
        <?php endif; ?>
        <?php if (can('invoices.view') && $invoice): ?>
            <a class="btn btn-light" href="<?= url('invoices/' . $invoice['id']) ?>"><?= icon('clipboard') ?> Invoice</a>
        <?php elseif (can('invoices.manage') && !in_array($j['status'], ['received', 'collected'], true)): ?>
            <form class="inline-form" method="post" action="<?= url('repairs/' . $j['id'] . '/invoice') ?>" data-confirm="Generate the invoice now? Labour from the approved quotation and all parts issued so far will be added. Parts issued later are added automatically." data-confirm-style="btn-primary" data-confirm-button="Generate invoice">
                <?= csrf_field() ?><button class="btn <?= in_array($j['status'], ['completed', 'ready_for_collection'], true) ? 'btn-primary' : 'btn-light' ?>" type="submit"><?= icon('clipboard') ?> Generate invoice</button>
            </form>
        <?php endif; ?>
        <?php if (can('collections.manage') && in_array($j['status'], App\Models\RepairJob::COLLECTABLE, true)): ?>
            <a class="btn btn-success" href="<?= url('repairs/' . $j['id'] . '/collect') ?>"><?= icon('check-circle') ?> Release device</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($late): ?>
    <div class="alert alert-warning"><?= icon('clock') ?><div>This repair is <strong><?= days_since($j['estimated_completion']) ?> day(s) past</strong> the promised date (<?= fmt_date($j['estimated_completion']) ?>).</div></div>
<?php endif; ?>
<?php if ($pendingQuote): ?>
    <div class="alert alert-info"><?= icon('file-text') ?><div>Quotation <a class="mono" href="<?= can('quotations.view') ? url('quotations/' . $pendingQuote['id']) : '#' ?>"><?= e($pendingQuote['quotation_number']) ?></a> (<?= money($pendingQuote['total']) ?>) is waiting for the customer's answer<?= $pendingQuote['valid_until'] < date('Y-m-d') ? ' — <strong>it has expired</strong>' : ', valid until ' . fmt_date($pendingQuote['valid_until']) ?>.</div></div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-body">
        <div class="stepper<?= $j['status'] === 'cancelled' ? ' cancelled' : '' ?>">
            <?php foreach ($steps as $code):
                $order = (int) $statuses[$code]['sort_order'];
                $cls = $j['status'] === $code ? 'current' : ($j['status'] !== 'cancelled' && $order < $currentOrder ? 'done' : '');
                if ($j['status'] === 'cancelled') { $cls = ''; } ?>
                <div class="step <?= $cls ?>"><div class="dot"><?= $cls === 'done' ? icon('check') : '' ?></div><?= e($statuses[$code]['label']) ?></div>
            <?php endforeach; ?>
            <?php if ($j['status'] === 'cancelled'): ?><div class="step current"><div class="dot"><?= icon('x') ?></div>Cancelled</div><?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-main">
    <!-- LEFT COLUMN -->
    <div class="stack">
        <div class="card">
            <div class="card-header"><h2>Job details</h2></div>
            <div class="card-body">
                <div class="grid grid-2">
                    <dl class="dl">
                        <dt>Customer</dt>
                        <dd><?php if (can('customers.view')): ?><a href="<?= url('customers/' . $j['customer_id']) ?>"><?= e($j['customer_name']) ?></a><?php else: ?><?= e($j['customer_name']) ?><?php endif; ?>
                            <?php if (!$isTech): ?><div class="cell-sub"><?= e($j['customer_phone']) ?></div><?php endif; ?></dd>
                        <dt>Device</dt>
                        <dd><?php if (can('devices.view')): ?><a href="<?= url('devices/' . $j['device_id']) ?>"><?= e($j['brand'] . ' ' . $j['model']) ?></a><?php else: ?><?= e($j['brand'] . ' ' . $j['model']) ?><?php endif; ?>
                            <div class="cell-sub"><?= e($j['category']) ?><?= $j['operating_system'] ? ' · ' . e($j['operating_system']) : '' ?><?= $j['colour'] ? ' · ' . e($j['colour']) : '' ?></div></dd>
                        <dt>IMEI / Serial</dt><dd class="mono text-sm"><?= e($j['imei'] ?: '') ?> <?= e($j['serial_number'] ?: '') ?></dd>
                        <dt>Technician</dt><dd><?= $j['technician_name'] ? e($j['technician_name']) : '<span class="text-warning">Not assigned</span>' ?></dd>
                    </dl>
                    <dl class="dl">
                        <dt>Promised by</dt><dd class="<?= $late ? 'text-danger' : '' ?>"><?= fmt_date($j['estimated_completion']) ?></dd>
                        <dt>Completed</dt><dd><?= fmt_datetime($j['completed_at']) ?></dd>
                        <?php if (!$isTech): ?>
                            <dt>Rough estimate</dt><dd><?= $j['estimated_cost'] !== null ? money($j['estimated_cost']) : '—' ?></dd>
                            <dt>Final cost</dt><dd><?= $invoice ? '<strong>' . money($invoice['total']) . '</strong>' : '<span class="muted">Not invoiced yet</span>' ?></dd>
                        <?php endif; ?>
                    </dl>
                </div>
                <hr style="border:0;border-top:1px solid var(--slate-200);margin:1rem 0">
                <dl class="dl">
                    <dt>Reported fault</dt><dd><?= nl2br(e($j['reported_fault'])) ?></dd>
                    <dt>Condition at intake</dt><dd><?= nl2br(e($j['device_condition'] ?: '—')) ?></dd>
                    <dt>Accessories</dt><dd><?= e($j['accessories'] ?: 'None recorded') ?></dd>
                    <dt>Counter check</dt><dd><?= e($j['initial_diagnosis'] ?: '—') ?></dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2>Diagnosis</h2>
                <?php if ($canWork && can('repairs.diagnose') && in_array($j['status'], App\Models\RepairJob::WORKABLE, true)): ?>
                    <a class="btn btn-light btn-sm" href="<?= url('repairs/' . $j['id'] . '/diagnosis') ?>"><?= icon('plus') ?> Add diagnosis</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (!$diagnostics): ?>
                    <p class="muted mb-0">No diagnosis recorded yet.</p>
                <?php endif; ?>
                <?php foreach ($diagnostics as $d): ?>
                    <div class="note">
                        <div class="note-meta"><?= fmt_datetime($d['diagnosed_at']) ?> · <?= e($d['recorded_by_name']) ?></div>
                        <div class="fw-600 mb-1"><?= e($d['identified_fault']) ?></div>
                        <dl class="dl text-sm">
                            <dt>Findings</dt><dd><?= nl2br(e($d['findings'])) ?></dd>
                            <?php if ($d['recommended_repairs']): ?><dt>Recommended</dt><dd><?= nl2br(e($d['recommended_repairs'])) ?></dd><?php endif; ?>
                            <?php if ($d['required_parts']): ?><dt>Parts needed</dt><dd><?= e($d['required_parts']) ?></dd><?php endif; ?>
                            <dt>Estimate</dt><dd>Labour <?= money($d['labour_cost']) ?> + parts <?= money($d['estimated_parts_cost']) ?> = <strong><?= money($d['labour_cost'] + $d['estimated_parts_cost']) ?></strong></dd>
                        </dl>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (can('quotations.view')): ?>
        <div class="card card-flush">
            <div class="card-header"><h2>Quotations</h2></div>
            <div class="card-body table-wrap">
                <?php if (!$quotations): ?>
                    <p class="muted" style="padding:1rem 1.15rem;margin:0"><?= $diagnostics ? 'No quotation yet.' : 'A quotation can be prepared once the technician has recorded a diagnosis.' ?></p>
                <?php else: ?>
                <table class="table table-responsive">
                    <thead><tr><th>Number</th><th>Issued</th><th>Valid until</th><th class="text-right">Total</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($quotations as $q): ?>
                        <tr>
                            <td class="mono"><a href="<?= url('quotations/' . $q['id']) ?>"><?= e($q['quotation_number']) ?></a></td>
                            <td><?= fmt_date($q['issued_at']) ?></td>
                            <td><?= fmt_date($q['valid_until']) ?></td>
                            <td class="text-right fw-600"><?= money($q['total']) ?></td>
                            <td><?= badge($q['status']) ?></td>
                            <td class="actions"><a class="btn btn-light btn-sm" href="<?= url('quotations/' . $q['id']) ?>">Open</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="card card-flush" id="parts">
            <div class="card-header"><h2>Spare parts used</h2>
                <?php if ($canWork && can('parts.request') && in_array($j['status'], ['under_diagnosis', 'awaiting_approval', 'awaiting_parts', 'in_repair'], true)): ?>
                    <button class="btn btn-primary btn-sm" type="button" data-modal-open="partModal"><?= icon('plus') ?> Request part</button>
                <?php endif; ?>
            </div>
            <div class="card-body table-wrap">
                <?php if (!$parts): ?>
                    <p class="muted" style="padding:1rem 1.15rem;margin:0">No parts requested for this job.</p>
                <?php else: ?>
                <table class="table table-responsive">
                    <thead><tr><th>Part</th><th class="text-center">Qty</th><?php if (!$isTech): ?><th class="text-right">Price</th><th class="text-right">Total</th><?php endif; ?><th>Status</th><th>Requested</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($parts as $p): ?>
                        <tr class="<?= in_array($p['status'], ['rejected', 'returned'], true) ? 'row-muted' : '' ?>">
                            <td><span class="cell-title"><?= e($p['part_name']) ?></span><div class="cell-sub mono"><?= e($p['sku']) ?><?= $p['status'] === 'requested' ? ' · ' . (int) $p['quantity_in_stock'] . ' in stock' : '' ?></div></td>
                            <td class="text-center"><?= (int) $p['quantity'] ?></td>
                            <?php if (!$isTech): ?><td class="text-right"><?= money($p['unit_price']) ?></td><td class="text-right"><?= money($p['quantity'] * $p['unit_price']) ?></td><?php endif; ?>
                            <td><?= badge($p['status']) ?><?php if ($p['notes']): ?><div class="cell-sub"><?= e($p['notes']) ?></div><?php endif; ?></td>
                            <td class="text-sm"><?= e($p['requested_by_name']) ?><div class="cell-sub"><?= fmt_datetime($p['requested_at']) ?></div>
                                <?php if ($p['actioned_by_name']): ?><div class="cell-sub"><?= e(ucfirst($p['status'])) ?> by <?= e($p['actioned_by_name']) ?></div><?php endif; ?></td>
                            <td class="actions">
                                <?php if ($p['status'] === 'requested' && can('parts.issue')): ?>
                                    <form class="inline-form" method="post" action="<?= url('repair-parts/' . $p['id'] . '/issue') ?>" data-confirm="Issue <?= (int) $p['quantity'] ?> x <?= e($p['part_name']) ?> from stock? The quantity will be deducted and the part billed to this job." data-confirm-style="btn-primary" data-confirm-button="Issue part">
                                        <?= csrf_field() ?><button class="btn btn-success btn-sm" type="submit"><?= icon('check') ?> Issue</button></form>
                                <?php endif; ?>
                                <?php if ($p['status'] === 'requested' && (can('parts.issue') || (int) $p['requested_by'] === $actor['id'])): ?>
                                    <form class="inline-form" method="post" action="<?= url('repair-parts/' . $p['id'] . '/reject') ?>" data-confirm="<?= can('parts.issue') ? 'Reject this part request?' : 'Withdraw your request?' ?>">
                                        <?= csrf_field() ?><input type="hidden" name="reason" value="<?= can('parts.issue') ? 'Rejected' : 'Withdrawn by requester' ?>"><button class="btn btn-light btn-sm" type="submit"><?= icon('x') ?></button></form>
                                <?php endif; ?>
                                <?php if ($p['status'] === 'issued' && can('parts.return') && $j['status'] !== 'collected'): ?>
                                    <button class="btn btn-light btn-sm" type="button" data-modal-open="returnModal<?= $p['id'] ?>" title="Return unused part to stock"><?= icon('rotate-ccw') ?> Return</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <div class="card" id="notes">
            <div class="card-header"><h2>Repair notes</h2></div>
            <div class="card-body">
                <?php if ($canWork || !$isTech): ?>
                <form method="post" action="<?= url('repairs/' . $j['id'] . '/notes') ?>" class="mb-2">
                    <?= csrf_field() ?>
                    <div class="form-group mb-1"><label for="note" class="label">Add a note</label>
                        <textarea class="form-control" id="note" name="note" required minlength="2" maxlength="2000" rows="2" placeholder="Progress, customer call, observation…"></textarea></div>
                    <div class="form-actions" style="padding-top:0"><button class="btn btn-light btn-sm" type="submit"><?= icon('plus') ?> Add note</button></div>
                </form>
                <?php endif; ?>
                <?php if (!$notes): ?><p class="muted mb-0">No notes yet.</p><?php endif; ?>
                <?php foreach ($notes as $n): ?>
                    <div class="note"><div class="note-meta"><?= e($n['user_name']) ?> (<?= e($n['role_name']) ?>) · <?= fmt_datetime($n['created_at']) ?></div><?= nl2br(e($n['note'])) ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- RIGHT COLUMN -->
    <div class="stack">
        <?php if ($transitions): ?>
        <div class="card">
            <div class="card-header"><h2>Update status</h2></div>
            <form class="card-body" method="post" action="<?= url('repairs/' . $j['id'] . '/status') ?>">
                <?= csrf_field() ?>
                <div class="form-group mb-2">
                    <label for="status">Move job to</label>
                    <select class="form-control" id="status" name="status" required>
                        <?php foreach ($transitions as $t): ?><option value="<?= e($t) ?>"><?= e($statuses[$t]['label']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group mb-2">
                    <label for="remarks">Remarks</label>
                    <input class="form-control<?= has_error('remarks') ?>" id="remarks" name="remarks" maxlength="255" placeholder="Optional — shown in the timeline">
                    <?= field_error('remarks') ?>
                </div>
                <?php if (can('repairs.override') && !$approvedQuote && in_array('in_repair', $transitions, true)): ?>
                    <label class="check mb-2 text-sm"><input type="checkbox" name="override" value="1"> Override: start repair without an approved quotation (reason required)</label>
                <?php endif; ?>
                <button class="btn btn-primary btn-block" type="submit"><?= icon('refresh') ?> Update status</button>
                <?php if ($j['status'] === 'ready_for_collection' || $j['status'] === 'cancelled'): ?>
                    <p class="help mt-1 mb-0">To hand the device back, use <strong>Release device</strong>.</p>
                <?php endif; ?>
            </form>
        </div>
        <?php elseif ($isOpen && $isTech && !$canWork): ?>
            <div class="alert alert-info"><?= icon('info') ?><div>This job has been reassigned. You can view it, but only the current technician can update it.</div></div>
        <?php endif; ?>

        <?php if (can('repairs.assign') && $isOpen && $j['status'] !== 'ready_for_collection'): ?>
        <div class="card">
            <div class="card-header"><h2><?= $j['technician_id'] ? 'Reassign technician' : 'Assign technician' ?></h2></div>
            <form class="card-body" method="post" action="<?= url('repairs/' . $j['id'] . '/assign') ?>">
                <?= csrf_field() ?>
                <div class="form-group mb-2">
                    <select class="form-control" name="technician_id" required aria-label="Technician">
                        <option value="">Select technician</option>
                        <?php foreach ($technicians as $t): if ((int) $t['id'] === (int) $j['technician_id']) continue; ?>
                            <option value="<?= $t['id'] ?>"><?= e($t['full_name']) ?> — <?= (int) $t['open_jobs'] ?> open job(s)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group mb-2"><input class="form-control" name="notes" maxlength="255" placeholder="Note (optional)" aria-label="Assignment note"></div>
                <button class="btn btn-light btn-block" type="submit"><?= icon('user-check') ?> <?= $j['technician_id'] ? 'Reassign' : 'Assign' ?></button>
            </form>
        </div>
        <?php endif; ?>

        <?php if (can('invoices.view')): ?>
        <div class="card">
            <div class="card-header"><h2>Billing</h2><?= $invoice ? badge($invoice['payment_status']) : '' ?></div>
            <div class="card-body">
                <?php if ($invoice): ?>
                    <div class="summary-box">
                        <div class="summary-row"><span>Invoice</span><a class="mono" href="<?= url('invoices/' . $invoice['id']) ?>"><?= e($invoice['invoice_number']) ?></a></div>
                        <div class="summary-row"><span>Labour</span><span><?= money($invoice['labour_total']) ?></span></div>
                        <div class="summary-row"><span>Parts</span><span><?= money($invoice['parts_total']) ?></span></div>
                        <?php if ((float) $invoice['other_total']): ?><div class="summary-row"><span>Other</span><span><?= money($invoice['other_total']) ?></span></div><?php endif; ?>
                        <?php if ((float) $invoice['discount_amount']): ?><div class="summary-row"><span>Discount</span><span>− <?= money($invoice['discount_amount']) ?></span></div><?php endif; ?>
                        <div class="summary-row total"><span>Total</span><span><?= money($invoice['total']) ?></span></div>
                        <div class="summary-row"><span>Paid</span><span class="text-success"><?= money($invoice['amount_paid']) ?></span></div>
                        <div class="summary-row <?= $invoice['balance'] > 0 ? 'balance' : '' ?>"><span>Balance</span><span><?= money($invoice['balance']) ?></span></div>
                    </div>
                    <?php if (can('payments.record') && $invoice['balance'] > 0 && !$invoice['is_void'] && $j['status'] !== 'collected'): ?>
                        <a class="btn btn-success btn-block mt-2" href="<?= url('invoices/' . $invoice['id']) ?>#payment"><?= icon('credit-card') ?> Record payment</a>
                    <?php endif; ?>
                <?php elseif ($approvedQuote): ?>
                    <p class="mb-1">Approved quotation: <strong><?= money($approvedQuote['total']) ?></strong></p>
                    <p class="muted text-sm mb-0">Generate the invoice to take a deposit or when the repair is complete.</p>
                <?php else: ?>
                    <p class="muted mb-0">No invoice yet.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($collection): ?>
        <div class="card">
            <div class="card-header"><h2>Collected</h2><?= $collection['is_override'] ? badge('urgent', 'Override') : '' ?></div>
            <div class="card-body">
                <dl class="dl text-sm">
                    <dt>Collected by</dt><dd><?= e($collection['collector_name']) ?><?= $collection['is_owner'] ? ' (owner)' : '' ?></dd>
                    <dt>ID number</dt><dd><?= e($collection['collector_id_number'] ?: '—') ?></dd>
                    <dt>Date</dt><dd><?= fmt_datetime($collection['collected_at']) ?></dd>
                    <dt>Released by</dt><dd><?= e($collection['released_by_name']) ?></dd>
                    <?php if ($collection['is_override']): ?><dt>Override reason</dt><dd><?= e($collection['override_reason']) ?></dd><?php endif; ?>
                    <?php if ((float) $collection['balance_at_collection'] > 0): ?><dt>Balance then</dt><dd class="text-danger"><?= money($collection['balance_at_collection']) ?></dd><?php endif; ?>
                    <?php if ($collection['notes']): ?><dt>Notes</dt><dd><?= e($collection['notes']) ?></dd><?php endif; ?>
                </dl>
            </div>
        </div>
        <?php elseif ($collectBlockers !== null && can('collections.view')): ?>
        <div class="card">
            <div class="card-header"><h2>Collection</h2></div>
            <div class="card-body">
                <?php if (!$collectBlockers): ?>
                    <p class="text-success mb-2"><?= icon('check-circle', 'icon-sm') ?> Ready to release to the customer.</p>
                <?php else: ?>
                    <ul class="text-sm text-danger" style="padding-left:1rem;margin-top:0"><?php foreach ($collectBlockers as $b): ?><li><?= e($b) ?></li><?php endforeach; ?></ul>
                <?php endif; ?>
                <?php if (can('collections.manage')): ?><a class="btn btn-success btn-block" href="<?= url('repairs/' . $j['id'] . '/collect') ?>"><?= icon('check-circle') ?> Release device</a><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header"><h2>Timeline</h2></div>
            <div class="card-body">
                <ul class="timeline">
                    <?php foreach (array_reverse($history) as $i => $h): ?>
                        <li class="<?= $i === 0 ? 'first' : '' ?>">
                            <div class="tl-title"><?= e($statuses[$h['to_status']]['label'] ?? $h['to_status']) ?></div>
                            <div class="tl-meta"><?= fmt_datetime($h['changed_at']) ?> · <?= e($h['user_name']) ?><?= $h['from_status'] ? ' · from ' . e($statuses[$h['from_status']]['label'] ?? $h['from_status']) : '' ?></div>
                            <?php if ($h['remarks']): ?><div class="tl-remark"><?= e($h['remarks']) ?></div><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <?php if ($assignments): ?>
        <div class="card">
            <div class="card-header"><h2>Assignment history</h2></div>
            <div class="card-body">
                <ul class="legend-list">
                    <?php foreach ($assignments as $a): ?>
                        <li><span><?= e($a['technician_name']) ?><div class="cell-sub">by <?= e($a['assigned_by_name']) ?><?= $a['notes'] ? ' — ' . e($a['notes']) : '' ?></div></span>
                            <span class="text-xs muted text-right"><?= fmt_date($a['assigned_at']) ?><br><?= $a['ended_at'] ? 'until ' . fmt_date($a['ended_at']) : '<span class="text-success">current</span>' ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Request part modal -->
<div class="modal" id="partModal" role="dialog" aria-modal="true" aria-labelledby="partModalTitle">
    <form class="modal-dialog" method="post" action="<?= url('repairs/' . $j['id'] . '/parts') ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h3 id="partModalTitle">Request spare part</h3><button type="button" class="btn btn-ghost btn-sm" data-modal-close><?= icon('x') ?></button></div>
        <div class="modal-body">
            <div class="form-group mb-2">
                <label for="spare_part_id">Spare part <span class="req">*</span></label>
                <select class="form-control" id="spare_part_id" name="spare_part_id" required>
                    <option value="">Select part</option>
                    <?php foreach ($spareParts as $sp): ?>
                        <option value="<?= $sp['id'] ?>"<?= (int) $sp['quantity_in_stock'] === 0 ? ' class="text-danger"' : '' ?>><?= e($sp['name'] . ' (' . $sp['sku'] . ') — ' . $sp['quantity_in_stock'] . ' in stock' . (!$isTech ? ' — ' . money($sp['selling_price']) : '')) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group mb-2">
                <label for="quantity">Quantity <span class="req">*</span></label>
                <input class="form-control" id="quantity" name="quantity" type="number" min="1" max="100" value="1" required>
            </div>
            <div class="form-group">
                <label for="part_notes">Notes</label>
                <input class="form-control" id="part_notes" name="notes" maxlength="255" placeholder="Optional">
            </div>
            <p class="help mt-2 mb-0"><?= can('parts.issue') || setting('require_part_approval', '1') !== '1'
                ? 'The part will be issued immediately: stock is deducted and the part is billed to this job.'
                : 'Your request will be sent to the front office/administrator for approval before stock is deducted.' ?></p>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-modal-close>Cancel</button><button class="btn btn-primary" type="submit"><?= icon('check') ?> Submit</button></div>
    </form>
</div>

<?php foreach ($parts as $p): if ($p['status'] !== 'issued') continue; ?>
<div class="modal" id="returnModal<?= $p['id'] ?>" role="dialog" aria-modal="true">
    <form class="modal-dialog" method="post" action="<?= url('repair-parts/' . $p['id'] . '/return') ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h3>Return part to stock</h3><button type="button" class="btn btn-ghost btn-sm" data-modal-close><?= icon('x') ?></button></div>
        <div class="modal-body">
            <p><?= (int) $p['quantity'] ?> x <strong><?= e($p['part_name']) ?></strong> will be added back to stock and removed from this job's invoice.</p>
            <div class="form-group"><label for="reason<?= $p['id'] ?>">Reason <span class="req">*</span></label>
                <input class="form-control" id="reason<?= $p['id'] ?>" name="reason" required minlength="3" maxlength="255" placeholder="e.g. Part not needed / wrong part issued"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-modal-close>Cancel</button><button class="btn btn-warning" type="submit">Return to stock</button></div>
    </form>
</div>
<?php endforeach; ?>
