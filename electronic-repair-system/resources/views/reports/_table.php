<?php
/** Report table shared by the screen and print views. $r = report array */
$fmt = function ($v, string $type) {
    if ($v === null || $v === '') return '<span class="muted">—</span>';
    return match ($type) {
        'money'   => money($v, false),
        'int'     => number_format((float) $v),
        'decimal' => number_format((float) $v, 1),
        'pct'     => number_format((float) $v, 1) . '%',
        'date'    => fmt_date((string) $v),
        default   => e((string) $v),
    };
};
$numeric = fn ($type) => in_array($type, ['money', 'int', 'decimal', 'pct'], true);
?>
<table class="table table-sm report-table">
    <thead><tr><?php foreach ($r['columns'] as [$label, $type]): ?><th class="<?= $numeric($type) ? 'text-right' : '' ?>"><?= e($label) ?><?= $type === 'money' ? ' (' . e(setting('currency', 'KES')) . ')' : '' ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php if (!$r['rows']): ?>
        <tr><td colspan="<?= count($r['columns']) ?>" class="muted text-center" style="padding:2rem">No data for this period.</td></tr>
    <?php endif; ?>
    <?php foreach ($r['rows'] as $row): ?>
        <tr><?php foreach ($r['columns'] as $key => [, $type]): ?><td class="<?= $numeric($type) ? 'text-right' : '' ?><?= $key === 'reference' || $key === 'invoice_number' || $key === 'sku' ? ' mono' : '' ?>"><?= $fmt($row[$key] ?? null, $type) ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
    <?php if ($r['totals'] && $r['rows']): ?>
    <tfoot><tr>
        <?php $first = true; foreach ($r['columns'] as $key => [, $type]): ?>
            <td class="<?= $numeric($type) ? 'text-right' : '' ?>"><?= $first ? 'Total (' . count($r['rows']) . ' rows)' : (array_key_exists($key, $r['totals']) ? $fmt($r['totals'][$key], $type) : '') ?></td>
        <?php $first = false; endforeach; ?>
    </tr></tfoot>
    <?php endif; ?>
</table>
