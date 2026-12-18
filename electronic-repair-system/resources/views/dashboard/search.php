<?php $total = array_sum(array_map('count', $results)); ?>
<div class="page-header">
    <div><h1>Search</h1><p><?= mb_strlen($q) < 2 ? 'Type at least 2 characters.' : $total . ' result(s) for "' . e($q) . '"' ?></p></div>
</div>
<form class="card mb-3" method="get" action="<?= url('search') ?>">
    <div class="card-body flex gap-1">
        <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Job number, customer name, phone, IMEI, serial, invoice, receipt or M-Pesa code" autofocus minlength="2" aria-label="Search">
        <button class="btn btn-primary" type="submit"><?= icon('search') ?> Search</button>
    </div>
</form>

<?php if (mb_strlen($q) >= 2 && !$total): ?>
    <div class="card"><div class="empty"><?= icon('search') ?><p class="mb-0">Nothing found. Check the spelling, or search by phone number or job number.</p></div></div>
<?php endif; ?>

<div class="stack">
<?php if ($results['repairs']): ?>
    <div class="card card-flush"><div class="card-header"><h2>Repair jobs</h2></div><div class="card-body table-wrap">
        <table class="table table-responsive"><tbody>
        <?php foreach ($results['repairs'] as $r): ?>
            <tr><td><a class="mono cell-title" href="<?= url('repairs/' . $r['id']) ?>"><?= e($r['reference']) ?></a></td><td><?= e($r['customer_name']) ?></td>
                <td><?= e($r['brand'] . ' ' . $r['model']) ?><div class="cell-sub"><?= e(mb_strimwidth($r['reported_fault'], 0, 70, '…')) ?></div></td><td><?= status_badge($r['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div></div>
<?php endif; ?>
<?php if ($results['customers']): ?>
    <div class="card card-flush"><div class="card-header"><h2>Customers</h2></div><div class="card-body table-wrap">
        <table class="table table-responsive"><tbody>
        <?php foreach ($results['customers'] as $c): ?>
            <tr><td><a class="cell-title" href="<?= url('customers/' . $c['id']) ?>"><?= e($c['full_name']) ?></a> <?= $c['is_archived'] ? badge('archived') : '' ?></td>
                <td class="mono"><?= e($c['customer_code']) ?></td><td><?= e($c['phone']) ?></td><td><?= e($c['email'] ?: '') ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div></div>
<?php endif; ?>
<?php if ($results['devices']): ?>
    <div class="card card-flush"><div class="card-header"><h2>Devices</h2></div><div class="card-body table-wrap">
        <table class="table table-responsive"><tbody>
        <?php foreach ($results['devices'] as $d): ?>
            <tr><td><a class="cell-title" href="<?= url('devices/' . $d['id']) ?>"><?= e($d['brand'] . ' ' . $d['model']) ?></a><div class="cell-sub"><?= e($d['category']) ?></div></td>
                <td class="mono text-sm"><?= e($d['imei'] ?: $d['serial_number']) ?></td><td><?= e($d['customer_name']) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div></div>
<?php endif; ?>
<?php if ($results['invoices']): ?>
    <div class="card card-flush"><div class="card-header"><h2>Invoices &amp; payments</h2></div><div class="card-body table-wrap">
        <table class="table table-responsive"><tbody>
        <?php foreach ($results['invoices'] as $i): ?>
            <tr><td><a class="mono cell-title" href="<?= url('invoices/' . $i['id']) ?>"><?= e($i['invoice_number']) ?></a></td><td class="mono"><?= e($i['reference']) ?></td>
                <td class="text-right"><?= money($i['total']) ?></td><td><?= badge($i['payment_status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div></div>
<?php endif; ?>
</div>
