<?php
$user = auth_user();
$current = request_path();
$menu = [
    ['/admin', 'Overview', 'layout-dashboard'],
    ['/admin/listings', 'Listings', 'building-2'],
    ['/admin/inquiries', 'Inquiries', 'inbox'],
    ['/admin/agents', 'Agents', 'users'],
    ['/admin/types', 'Property types', 'tag'],
    ['/admin/locations', 'Locations', 'map-pin'],
    ['/admin/amenities', 'Amenities', 'list-checks'],
    ['/admin/users', 'Users', 'shield'],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($pageTitle ?? 'Dashboard') ?> · Prona admin</title>
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body>
<div class="admin-shell">
    <aside class="sidebar" id="sidebar">
        <a class="logo" href="<?= e(url('/admin')) ?>"><span class="logo-mark" aria-hidden="true"></span>Prona</a>
        <nav>
            <?php foreach ($menu as [$href, $label, $iconName]):
                $active = $href === '/admin' ? $current === '/admin' : str_starts_with($current, $href); ?>
                <a href="<?= e(url($href)) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= icon($iconName) ?><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <a class="sidebar-site" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><?= icon('external-link') ?>View website</a>
    </aside>
    <div class="admin-main">
        <header class="topbar">
            <button class="icon-btn sidebar-toggle" type="button" data-sidebar-toggle aria-controls="sidebar" aria-expanded="false"><?= icon('menu') ?><span class="sr-only">Menu</span></button>
            <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
            <div class="topbar-user">
                <?php if ($user['role'] !== 'admin'): ?><span class="pill pill-muted" title="You can look around, but changes are disabled">Read-only</span><?php endif; ?>
                <span class="topbar-name"><?= e($user['name']) ?></span>
                <form method="post" action="<?= e(url('/logout')) ?>">
                    <?= csrf_field() ?>
                    <button class="icon-btn" type="submit" title="Sign out"><?= icon('log-out') ?><span class="sr-only">Sign out</span></button>
                </form>
            </div>
        </header>
        <div class="admin-content">
            <?php partial('flash') ?>
            <?= $content ?>
        </div>
    </div>
</div>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>
