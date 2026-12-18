<?php
/**
 * Main application layout: sidebar + top bar + page content.
 * Variables: $content (page HTML), $title, $breadcrumbs (['Label' => 'url', 'Current' => null])
 */
use App\Core\DB;

$user = auth();
$unread = (int) DB::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$user['id']]);
$pendingParts = can('parts.issue') ? (int) DB::value("SELECT COUNT(*) FROM repair_parts WHERE status = 'requested'") : 0;
$myJobs = $user['technician_id'] ? (int) DB::value("SELECT COUNT(*) FROM repair_jobs j JOIN repair_statuses s ON s.code = j.status WHERE j.technician_id = ? AND s.is_open = 1 AND j.status NOT IN ('ready_for_collection')", [$user['technician_id']]) : 0;
$readyCount = can('collections.manage') ? (int) DB::value("SELECT COUNT(*) FROM repair_jobs WHERE status = 'ready_for_collection'") : 0;
$initials = implode('', array_map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)), array_slice(explode(' ', $user['full_name']), 0, 2)));
$appName = config('app')['name'];
$success = App\Core\Session::pullFlash('success');
$error = App\Core\Session::pullFlash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? 'Dashboard') . ' · ' . $appName) ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><rect width='24' height='24' rx='6' fill='%230d9488'/><path d='M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l2.5-2.5a5 5 0 0 1-6.6 6.6l-5.4 5.4a1.8 1.8 0 0 1-2.5-2.5l5.4-5.4a5 5 0 0 1 6.6-6.6z' fill='white'/></svg>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<div class="app">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <span class="brand-mark"><?= icon('tool') ?></span>
            <div><?= e($appName) ?><small>Repair &amp; Service Management</small></div>
        </div>
        <nav class="sidebar-nav" aria-label="Main navigation">
            <a class="nav-link<?= nav_active('dashboard') ?>" href="<?= url('dashboard') ?>"><?= icon('grid') ?> Dashboard</a>

            <div class="nav-section">Front office</div>
            <?php if (can('customers.view')): ?>
                <a class="nav-link<?= nav_active('customers') ?>" href="<?= url('customers') ?>"><?= icon('users') ?> Customers</a>
            <?php endif; ?>
            <?php if (can('devices.view')): ?>
                <a class="nav-link<?= nav_active('devices') ?>" href="<?= url('devices') ?>"><?= icon('smartphone') ?> Devices</a>
            <?php endif; ?>
            <a class="nav-link<?= nav_active('repairs') ?>" href="<?= url('repairs') ?>"><?= icon('tool') ?> <?= $user['role'] === 'technician' ? 'My Repair Jobs' : 'Repair Jobs' ?>
                <?php if ($myJobs): ?><span class="count"><?= $myJobs ?></span><?php endif; ?>
                <?php if ($pendingParts): ?><span class="count" title="Part requests awaiting approval" style="background:#d97706"><?= $pendingParts ?></span><?php endif; ?>
            </a>
            <?php if (can('quotations.view')): ?>
                <a class="nav-link<?= nav_active('quotations') ?>" href="<?= url('quotations') ?>"><?= icon('file-text') ?> Quotations</a>
            <?php endif; ?>
            <?php if (can('collections.view')): ?>
                <a class="nav-link<?= nav_active('collections') ?>" href="<?= url('collections') ?>"><?= icon('check-circle') ?> Collections
                    <?php if ($readyCount): ?><span class="count"><?= $readyCount ?></span><?php endif; ?></a>
            <?php endif; ?>

            <?php if (can('invoices.view') || can('payments.view')): ?>
                <div class="nav-section">Billing</div>
                <?php if (can('invoices.view')): ?>
                    <a class="nav-link<?= nav_active('invoices') ?>" href="<?= url('invoices') ?>"><?= icon('clipboard') ?> Invoices</a>
                <?php endif; ?>
                <?php if (can('payments.view')): ?>
                    <a class="nav-link<?= nav_active('payments') ?>" href="<?= url('payments') ?>"><?= icon('credit-card') ?> Payments</a>
                <?php endif; ?>
            <?php endif; ?>

            <div class="nav-section">Workshop &amp; stock</div>
            <?php if (can('technicians.view')): ?>
                <a class="nav-link<?= nav_active('technicians') ?>" href="<?= url('technicians') ?>"><?= icon('user-check') ?> Technicians</a>
            <?php endif; ?>
            <a class="nav-link<?= nav_active('inventory') ?>" href="<?= url('inventory') ?>"><?= icon('package') ?> Inventory</a>
            <?php if (can('inventory.view') && $user['role'] !== 'technician'): ?>
                <a class="nav-link<?= nav_active('stock-movements') ?>" href="<?= url('stock-movements') ?>"><?= icon('layers') ?> Stock Movements</a>
            <?php endif; ?>
            <?php if (can('suppliers.view')): ?>
                <a class="nav-link<?= nav_active('suppliers') ?>" href="<?= url('suppliers') ?>"><?= icon('truck') ?> Suppliers</a>
            <?php endif; ?>
            <?php if (can('purchases.view')): ?>
                <a class="nav-link<?= nav_active('purchases') ?>" href="<?= url('purchases') ?>"><?= icon('cart') ?> Purchases</a>
            <?php endif; ?>

            <?php if (can('reports.view') || can('users.manage')): ?>
                <div class="nav-section">Management</div>
                <?php if (can('reports.view')): ?>
                    <a class="nav-link<?= nav_active('reports') ?>" href="<?= url('reports') ?>"><?= icon('bar-chart') ?> Reports</a>
                <?php endif; ?>
                <?php if (can('users.manage')): ?>
                    <a class="nav-link<?= nav_active('users') ?>" href="<?= url('users') ?>"><?= icon('shield') ?> Users</a>
                <?php endif; ?>
                <?php if (can('audit.view')): ?>
                    <a class="nav-link<?= nav_active('audit-logs') ?>" href="<?= url('audit-logs') ?>"><?= icon('activity') ?> Audit Logs</a>
                <?php endif; ?>
                <?php if (can('settings.manage')): ?>
                    <a class="nav-link<?= nav_active('settings') ?>" href="<?= url('settings') ?>"><?= icon('settings') ?> Settings</a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">Signed in as <?= e($user['role_name']) ?></div>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="main">
        <header class="topbar">
            <button class="menu-toggle" type="button" data-toggle-sidebar aria-label="Open menu"><?= icon('menu') ?></button>
            <form class="topbar-search" action="<?= url('search') ?>" method="get" role="search">
                <?= icon('search') ?>
                <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search job no., customer, phone, IMEI…" aria-label="Search">
            </form>
            <div class="topbar-actions">
                <?php if (can('repairs.create')): ?>
                    <a class="btn btn-accent btn-sm no-print" href="<?= url('repairs/create') ?>"><?= icon('plus') ?> <span class="hide-sm">New repair</span></a>
                <?php endif; ?>
                <a class="icon-btn" href="<?= url('notifications') ?>" title="Notifications" aria-label="Notifications">
                    <?= icon('bell') ?>
                    <?php if ($unread): ?><span class="dot"><?= $unread > 99 ? '99+' : $unread ?></span><?php endif; ?>
                </a>
                <div class="user-menu">
                    <button class="user-menu-btn" type="button" data-dropdown="userMenu" aria-haspopup="true">
                        <span class="avatar"><?= e($initials) ?></span>
                        <span class="user-meta"><strong><?= e($user['full_name']) ?></strong><span><?= e($user['role_name']) ?></span></span>
                        <?= icon('chevron-down', 'icon-sm') ?>
                    </button>
                    <div class="dropdown" id="userMenu">
                        <a href="<?= url('profile') ?>"><?= icon('user') ?> My profile</a>
                        <a href="<?= url('notifications') ?>"><?= icon('bell') ?> Notifications</a>
                        <hr>
                        <form method="post" action="<?= url('logout') ?>">
                            <?= csrf_field() ?>
                            <button type="submit"><?= icon('log-out') ?> Log out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="content">
            <?php if (!empty($breadcrumbs)): ?>
                <nav class="breadcrumbs" aria-label="Breadcrumb">
                    <a href="<?= url('dashboard') ?>">Home</a>
                    <?php foreach ($breadcrumbs as $label => $link): ?>
                        <?= icon('chevron-right') ?>
                        <?php if ($link): ?><a href="<?= e($link) ?>"><?= e($label) ?></a><?php else: ?><span><?= e($label) ?></span><?php endif; ?>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
            <?= $content ?>
        </main>
    </div>
</div>

<div class="toast-stack" aria-live="polite">
    <?php if ($success): ?>
        <div class="toast toast-success" role="status"><?= icon('check-circle') ?><div><?= e($success) ?></div><button type="button" aria-label="Close"><?= icon('x', 'icon-sm') ?></button></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="toast toast-error" role="alert"><?= icon('alert') ?><div><?= e($error) ?></div><button type="button" aria-label="Close"><?= icon('x', 'icon-sm') ?></button></div>
    <?php endif; ?>
</div>

<div class="modal" id="confirmModal" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
    <div class="modal-dialog">
        <div class="modal-header"><h3 id="confirmTitle">Please confirm</h3></div>
        <div class="modal-body"><p id="confirmMessage" class="mb-0"></p></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light" data-confirm-cancel>Cancel</button>
            <button type="button" class="btn btn-danger" id="confirmOk">Yes, continue</button>
        </div>
    </div>
</div>

<script src="<?= asset('js/app.js') ?>"></script>
<?= App\Core\View::yieldSection('scripts') ?>
</body>
</html>
