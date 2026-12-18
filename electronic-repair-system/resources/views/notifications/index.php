<?php
$icons = ['repair_new' => ['tool', 'tone-blue'], 'repair_assigned' => ['user-check', 'tone-indigo'], 'repair_status' => ['refresh', 'tone-blue'],
          'repair_diagnosed' => ['search', 'tone-teal'], 'repair_completed' => ['check-circle', 'tone-green'], 'quotation_pending' => ['file-text', 'tone-amber'],
          'part_request' => ['package', 'tone-amber'], 'part_issued' => ['package', 'tone-green'], 'part_rejected' => ['x', 'tone-red'],
          'quotation_approved' => ['check-circle', 'tone-green'], 'quotation_rejected' => ['x', 'tone-red'],
          'low_stock' => ['alert', 'tone-red'], 'collection_override' => ['alert', 'tone-red']];
?>
<div class="page-header">
    <div><h1>Notifications</h1><p>Alerts about jobs, parts, stock and approvals.</p></div>
    <div class="page-actions">
        <form class="inline-form" method="post" action="<?= url('notifications/read-all') ?>"><?= csrf_field() ?><button class="btn btn-light" type="submit"><?= icon('check') ?> Mark all as read</button></form>
    </div>
</div>
<div class="tabs">
    <a class="<?= !$unreadOnly ? 'active' : '' ?>" href="<?= url('notifications') ?>">All</a>
    <a class="<?= $unreadOnly ? 'active' : '' ?>" href="<?= url('notifications', ['filter' => 'unread']) ?>">Unread</a>
</div>
<div class="card card-flush">
    <?php if (!$page->items): ?>
        <div class="empty"><?= icon('bell') ?><p class="mb-0">No notifications.</p></div>
    <?php else: ?>
    <ul class="notification-list">
        <?php foreach ($page->items as $n): [$ic, $tone] = $icons[$n['type']] ?? ['bell', 'tone-slate']; ?>
            <li class="<?= $n['is_read'] ? '' : 'unread' ?>">
                <form method="post" action="<?= url('notifications/' . $n['id'] . '/open') ?>">
                    <?= csrf_field() ?>
                    <button type="submit">
                        <span class="stat-icon <?= $tone ?>"><?= icon($ic) ?></span>
                        <span class="n-body"><strong><?= e($n['title']) ?></strong><span><?= e($n['message']) ?></span></span>
                        <span class="n-time"><?= time_ago($n['created_at']) ?></span>
                    </button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php App\Core\View::partial('partials/pagination', ['p' => $page]); ?>
</div>
