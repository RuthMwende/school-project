<?php
/** One stock-ledger row. $m = inventory_transactions row joined with job/purchase; $showPart = bool */
$labels = ['purchase_in' => 'Purchase received', 'repair_out' => 'Used on repair', 'repair_return' => 'Returned from repair',
           'adjustment_in' => 'Adjustment (+)', 'adjustment_out' => 'Adjustment (−)', 'opening_stock' => 'Opening stock'];
$tones = ['purchase_in' => 'green', 'repair_out' => 'blue', 'repair_return' => 'teal', 'adjustment_in' => 'amber', 'adjustment_out' => 'red', 'opening_stock' => 'slate'];
?>
<tr>
    <td class="nowrap"><?= fmt_datetime($m['created_at']) ?></td>
    <?php if (!empty($showPart)): ?><td><a href="<?= url('inventory/' . $m['spare_part_id']) ?>"><?= e($m['part_name']) ?></a><div class="cell-sub mono"><?= e($m['sku']) ?></div></td><?php endif; ?>
    <td><span class="badge badge-<?= $tones[$m['txn_type']] ?? 'slate' ?>"><?= e($labels[$m['txn_type']] ?? $m['txn_type']) ?></span></td>
    <td class="text-center fw-600 <?= $m['quantity'] < 0 ? 'text-danger' : 'text-success' ?>"><?= $m['quantity'] > 0 ? '+' : '' ?><?= (int) $m['quantity'] ?></td>
    <td class="text-center"><?= (int) $m['balance_after'] ?></td>
    <td class="text-sm">
        <?php if ($m['job_id']): ?><a class="mono" href="<?= url('repairs/' . $m['job_id']) ?>"><?= e($m['reference']) ?></a><?php endif; ?>
        <?php if ($m['purchase_id']): ?><?php if (can('purchases.view')): ?><a class="mono" href="<?= url('purchases/' . $m['purchase_id']) ?>"><?= e($m['purchase_number']) ?></a><?php else: ?><span class="mono"><?= e($m['purchase_number']) ?></span><?php endif; ?><?php endif; ?>
        <?= e($m['notes'] ?? '') ?>
    </td>
    <td class="text-sm"><?= e($m['user_name']) ?></td>
</tr>
