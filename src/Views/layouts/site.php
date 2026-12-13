<?php
$current = request_path();
$purpose = $_GET['purpose'] ?? '';
$user = auth_user();
$nav = [
    ['/properties?purpose=sale', 'Shitje', $current === '/properties' && $purpose === 'sale'],
    ['/properties?purpose=rent', 'Qira', $current === '/properties' && $purpose === 'rent'],
    ['/properties', 'Të gjitha pronat', $current === '/properties' && $purpose === '' || str_starts_with($current, '/properties/')],
    ['/map', 'Harta', $current === '/map'],
    ['/agencies', 'Agjencitë', str_starts_with($current, '/agencies') || str_starts_with($current, '/agents')],
    ['/mortgage', 'Kalkulatori', $current === '/mortgage'],
];
$unread = $user ? (new RealEstate\Repositories\MessageRepository())->unreadCount((int) $user['id']) : 0;
$favoriteCount = $user ? (new RealEstate\Repositories\FavoriteRepository())->count((int) $user['id']) : 0;
?>
<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' · ' . e(site_name()) : e(site_name()) . ' · Prona për shitje dhe me qira në Kosovë' ?></title>
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
    <?php if (!empty($withMap)): ?><link rel="stylesheet" href="<?= e(asset('vendor/leaflet/leaflet.css')) ?>"><?php endif; ?>
</head>
<body data-auth="<?= $user ? '1' : '0' ?>" data-base="<?= e(base_path()) ?>" data-csrf="<?= e(csrf_token()) ?>">
<a class="skip-link" href="#main">Kalo te përmbajtja</a>
<header class="site-header">
    <div class="container header-row">
        <a class="logo" href="<?= e(url('/')) ?>" aria-label="<?= e(site_name()) ?>, faqja kryesore">
            <span class="logo-mark" aria-hidden="true"></span><span><?= e(site_name()) ?></span>
        </a>
        <nav class="site-nav" id="site-nav" aria-label="Navigimi kryesor">
            <?php foreach ($nav as [$href, $label, $active]): ?>
                <a href="<?= e(url($href)) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
            <div class="nav-mobile-extra">
                <a href="<?= e(url('/compare')) ?>" data-compare-link>Krahaso <span class="count-badge" data-compare-count hidden></span></a>
                <a href="<?= e(url('/about')) ?>">Rreth nesh</a>
                <a href="<?= e(url('/contact')) ?>">Kontakt</a>
            </div>
        </nav>
        <div class="header-actions">
            <a class="header-icon" href="<?= e(url('/compare')) ?>" data-compare-link title="Krahaso pronat"><?= icon('git-compare-arrows') ?><span class="sr-only">Krahaso</span><span class="count-badge" data-compare-count hidden></span></a>
            <a class="header-icon" href="<?= e(url($user ? '/account/favorites' : '/saved')) ?>" data-saved-link title="Të ruajturat"><?= icon('heart') ?><span class="sr-only">Të ruajturat</span><span class="count-badge" data-saved-count<?= $favoriteCount ? '' : ' hidden' ?>><?= $favoriteCount ?: '' ?></span></a>
            <?php if ($user): ?>
                <a class="header-icon hide-sm" href="<?= e(url('/account/messages')) ?>" title="Mesazhet"><?= icon('message-square') ?><span class="sr-only">Mesazhet</span><?php if ($unread): ?><span class="count-badge"><?= $unread ?></span><?php endif; ?></a>
                <details class="account-menu">
                    <summary><?= avatar($user['name'], null, 'avatar avatar-sm') ?><span class="hide-sm"><?= e($user['first_name'] ?? $user['name']) ?></span><?= icon('chevron-down') ?></summary>
                    <div class="account-menu-panel">
                        <p class="account-menu-head"><strong><?= e($user['name']) ?></strong><span><?= e($user['email']) ?></span></p>
                        <a href="<?= e(url('/account')) ?>"><?= icon('layout-dashboard') ?>Paneli im</a>
                        <a href="<?= e(url('/account/listings')) ?>"><?= icon('building-2') ?>Pronat e mia</a>
                        <a href="<?= e(url('/account/messages')) ?>"><?= icon('message-square') ?>Mesazhet<?php if ($unread): ?> <span class="count-badge count-badge-inline"><?= $unread ?></span><?php endif; ?></a>
                        <a href="<?= e(url('/account/profile')) ?>"><?= icon('user-round') ?>Profili</a>
                        <?php if (is_staff()): ?><a href="<?= e(url('/admin')) ?>"><?= icon('shield') ?>Administrimi</a><?php endif; ?>
                        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button type="submit"><?= icon('log-out') ?>Dil</button></form>
                    </div>
                </details>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm hide-sm" href="<?= e(url('/login')) ?>">Kyçu</a>
            <?php endif; ?>
            <a class="btn btn-primary btn-sm" href="<?= e(url($user ? '/account/listings/new' : '/register')) ?>"><?= icon('plus') ?><span class="hide-xs">Publiko pronë</span></a>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle><?= icon('menu') ?><span class="sr-only">Menyja</span></button>
        </div>
    </div>
</header>

<main id="main">
    <?php partial('flash') ?>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="logo" href="<?= e(url('/')) ?>"><span class="logo-mark" aria-hidden="true"></span><?= e(site_name()) ?></a>
            <p>Platformë për blerjen, shitjen dhe qiranë e pronave në Kosovë. Pronarët publikojnë falas, agjencitë e verifikuara kanë profilin e tyre.</p>
            <div class="footer-social">
                <a href="#" aria-label="Facebook"><?= icon('facebook') ?></a>
                <a href="#" aria-label="Instagram"><?= icon('instagram') ?></a>
                <a href="#" aria-label="LinkedIn"><?= icon('linkedin') ?></a>
            </div>
        </div>
        <div>
            <h2 class="footer-title">Prona</h2>
            <a href="<?= e(url('/properties?purpose=sale')) ?>">Në shitje</a>
            <a href="<?= e(url('/properties?purpose=rent')) ?>">Me qira</a>
            <a href="<?= e(url('/properties?type=1')) ?>">Banesa</a>
            <a href="<?= e(url('/properties?type=4')) ?>">Toka</a>
            <a href="<?= e(url('/properties?type=5')) ?>">Lokale</a>
        </div>
        <div>
            <h2 class="footer-title">Mjete</h2>
            <a href="<?= e(url('/map')) ?>">Harta e pronave</a>
            <a href="<?= e(url('/mortgage')) ?>">Kalkulatori i kredisë</a>
            <a href="<?= e(url('/compare')) ?>">Krahaso pronat</a>
            <a href="<?= e(url('/agencies')) ?>">Agjencitë</a>
        </div>
        <div>
            <h2 class="footer-title">Kompania</h2>
            <a href="<?= e(url('/about')) ?>">Rreth nesh</a>
            <a href="<?= e(url('/contact')) ?>">Kontakt</a>
            <a href="<?= e(url('/register')) ?>">Krijo llogari</a>
        </div>
        <div>
            <h2 class="footer-title">Kontakt</h2>
            <p><?= e(setting('contact_address', 'Prishtinë')) ?></p>
            <p><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', setting('contact_phone'))) ?>"><?= e(setting('contact_phone')) ?></a><br>
            <a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a></p>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© <?= date('Y') ?> <?= e(site_name()) ?>. Projekt demonstrues: pronat, agjencitë dhe personat janë fiktivë.</span>
        <span>Fotot: Unsplash · Zhvilluar nga <a href="https://www.arlindhyseni.online" target="_blank" rel="noopener">www.arlindhyseni.online</a></span>
    </div>
</footer>
<div class="compare-bar" data-compare-bar hidden>
    <div class="container compare-bar-inner">
        <span data-compare-text></span>
        <button class="btn btn-ghost btn-sm" type="button" data-compare-clear>Pastro</button>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/compare')) ?>" data-compare-link>Krahaso tani</a>
    </div>
</div>
<?php if (!empty($withMap)): ?><script src="<?= e(asset('vendor/leaflet/leaflet.js')) ?>" defer></script><?php endif; ?>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
