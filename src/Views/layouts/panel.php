<?php
/**
 * Shared layout for the user dashboard (/account) and the admin panel (/admin).
 * The sidebar changes with the area; everything else is the same.
 */
$user = auth_user();
$current = request_path();
$inAdmin = str_starts_with($current, '/admin');

if ($inAdmin) {
    $counts = db()->query("SELECT
            (SELECT COUNT(*) FROM listings WHERE moderation = 'pending') AS pending,
            (SELECT COUNT(*) FROM contacts WHERE status = 'new') AS inquiries,
            (SELECT COUNT(*) FROM reports WHERE status = 'open') AS reports")->fetch();
    $menu = [
        'Paneli' => [
            ['/admin', 'Përmbledhje', 'layout-dashboard', null],
            ['/admin/analytics', 'Analitika', 'chart-column', null],
        ],
        'Përmbajtja' => [
            ['/admin/listings', 'Pronat', 'building-2', (int) $counts['pending']],
            ['/admin/inquiries', 'Kërkesat', 'inbox', (int) $counts['inquiries']],
            ['/admin/reports', 'Raportimet', 'flag', (int) $counts['reports']],
            ['/admin/users', 'Përdoruesit', 'users', null],
            ['/admin/agencies', 'Agjencitë', 'building', null],
            ['/admin/agents', 'Agjentët', 'id-card', null],
        ],
        'Konfigurimi' => [
            ['/admin/types', 'Kategoritë', 'tag', null],
            ['/admin/locations', 'Qytetet', 'map-pin', null],
            ['/admin/amenities', 'Karakteristikat', 'list-checks', null],
            ['/admin/settings', 'Cilësimet', 'settings', null],
            ['/admin/outbox', 'Email-at', 'mail', null],
        ],
    ];
} else {
    $unread = (new RealEstate\Repositories\MessageRepository())->unreadCount((int) $user['id']);
    $menu = [
        'Llogaria ime' => [
            ['/account', 'Përmbledhje', 'layout-dashboard', null],
            ['/account/listings', 'Pronat e mia', 'building-2', null],
            ['/account/listings/new', 'Publiko pronë', 'circle-plus', null],
            ['/account/favorites', 'Të preferuarat', 'heart', null],
            ['/account/searches', 'Kërkimet e ruajtura', 'bell', null],
            ['/account/messages', 'Mesazhet', 'message-square', $unread],
        ],
        'Profili' => [
            ['/account/profile', 'Profili im', 'user-round', null],
            ['/account/settings', 'Cilësimet', 'settings', null],
        ],
    ];
    if (is_staff()) {
        $menu['Administrimi'] = [['/admin', 'Paneli i administratorit', 'shield', null]];
    }
}
$isActive = static function (string $href) use ($current): bool {
    if ($href === '/admin' || $href === '/account') {
        return $current === $href;
    }
    if ($href === '/account/listings') {
        return $current === $href || (bool) preg_match('#^/account/listings/\d+#', $current);
    }
    return $current === $href || str_starts_with($current, $href . '/');
};
?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($pageTitle ?? 'Paneli') ?> · <?= e(site_name()) ?></title>
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/panel.css')) ?>">
    <?php if (!empty($withMap)): ?><link rel="stylesheet" href="<?= e(asset('vendor/leaflet/leaflet.css')) ?>"><?php endif; ?>
</head>
<body class="<?= $inAdmin ? 'area-admin' : 'area-account' ?>" data-base="<?= e(base_path()) ?>" data-csrf="<?= e(csrf_token()) ?>">
<div class="admin-shell">
    <aside class="sidebar" id="sidebar">
        <a class="logo" href="<?= e(url('/')) ?>"><span class="logo-mark" aria-hidden="true"></span><?= e(site_name()) ?></a>
        <?php if ($inAdmin): ?><span class="sidebar-area">Administrimi</span><?php endif; ?>
        <nav aria-label="Menyja e panelit">
            <?php foreach ($menu as $group => $items): ?>
                <span class="sidebar-group"><?= e($group) ?></span>
                <?php foreach ($items as [$href, $label, $iconName, $badge]): ?>
                    <a href="<?= e(url($href)) ?>"<?= $isActive($href) ? ' aria-current="page"' : '' ?>><?= icon($iconName) ?><span><?= e($label) ?></span><?php if ($badge): ?><span class="nav-badge"><?= (int) $badge ?></span><?php endif; ?></a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <a class="sidebar-site" href="<?= e(url('/')) ?>"><?= icon('arrow-left') ?>Kthehu te faqja</a>
    </aside>
    <div class="admin-main">
        <header class="topbar">
            <button class="icon-btn sidebar-toggle" type="button" data-sidebar-toggle aria-controls="sidebar" aria-expanded="false"><?= icon('menu') ?><span class="sr-only">Menyja</span></button>
            <h1><?= e($pageTitle ?? 'Paneli') ?></h1>
            <div class="topbar-user">
                <?php if ($inAdmin && $user['role'] !== 'admin'): ?><span class="pill pill-warn" title="Mund të shikoni gjithçka, por ndryshimet janë të çaktivizuara">Vetëm shikim</span><?php endif; ?>
                <?php if (!$inAdmin): ?><a class="btn btn-primary btn-sm hide-sm" href="<?= e(url('/account/listings/new')) ?>"><?= icon('plus') ?>Publiko pronë</a><?php endif; ?>
                <a class="topbar-person" href="<?= e(url('/account/profile')) ?>"><?= avatar($user['name']) ?><span class="topbar-name"><?= e($user['name']) ?></span></a>
                <form method="post" action="<?= e(url('/logout')) ?>">
                    <?= csrf_field() ?>
                    <button class="icon-btn" type="submit" title="Dil"><?= icon('log-out') ?><span class="sr-only">Dil</span></button>
                </form>
            </div>
        </header>
        <div class="admin-content">
            <?php partial('flash') ?>
            <?= $content ?>
        </div>
    </div>
</div>
<?php if (!empty($withMap)): ?><script src="<?= e(asset('vendor/leaflet/leaflet.js')) ?>" defer></script><?php endif; ?>
<script src="<?= e(asset('js/panel.js')) ?>" defer></script>
</body>
</html>
