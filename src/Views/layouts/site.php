<?php
$current = request_path();
$nav = ['/listings?purpose=sale' => 'Buy', '/listings?purpose=rent' => 'Rent', '/agents' => 'Agents', '/contact' => 'Contact'];
$activePurpose = $_GET['purpose'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' · Prona' : 'Prona · Homes for sale and rent in Kosovo' ?></title>
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container header-row">
        <a class="logo" href="<?= e(url('/')) ?>">
            <span class="logo-mark" aria-hidden="true"></span>Prona
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>
            <?= icon('menu') ?><span class="sr-only">Menu</span>
        </button>
        <nav class="site-nav" id="site-nav">
            <?php foreach ($nav as $href => $label):
                $path = strtok($href, '?');
                $active = $path === '/listings'
                    ? ($current === '/listings' && str_contains($href, 'purpose=' . $activePurpose) && $activePurpose !== '')
                    : $current === $path; ?>
                <a href="<?= e(url($href)) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
            <?php if (auth_user()): ?>
                <a class="nav-account" href="<?= e(url('/admin')) ?>">Dashboard</a>
            <?php else: ?>
                <a class="nav-account" href="<?= e(url('/login')) ?>">Agent sign-in</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main id="main">
    <?php partial('flash') ?>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="logo" href="<?= e(url('/')) ?>"><span class="logo-mark" aria-hidden="true"></span>Prona</a>
            <p class="muted">Apartments, houses and commercial space across Kosovo, listed by local agents who answer the phone.</p>
        </div>
        <div>
            <h2 class="footer-title">Browse</h2>
            <a href="<?= e(url('/listings?purpose=sale')) ?>">For sale</a>
            <a href="<?= e(url('/listings?purpose=rent')) ?>">For rent</a>
            <a href="<?= e(url('/listings?sort=newest')) ?>">Newest listings</a>
        </div>
        <div>
            <h2 class="footer-title">Company</h2>
            <a href="<?= e(url('/agents')) ?>">Our agents</a>
            <a href="<?= e(url('/contact')) ?>">Contact</a>
            <a href="<?= e(url('/login')) ?>">Agent sign-in</a>
        </div>
        <div>
            <h2 class="footer-title">Office</h2>
            <p>Rr. Nëna Terezë 12<br>10000 Prishtinë</p>
            <p><a href="tel:+38344100100">+383 44 100 100</a></p>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© <?= date('Y') ?> Prona. Demo project, listings are fictional.</span>
    </div>
</footer>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
