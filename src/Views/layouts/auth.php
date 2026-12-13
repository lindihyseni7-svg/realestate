<!doctype html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($pageTitle ?? 'Kyçu') ?> · <?= e(site_name()) ?></title>
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
</head>
<body class="auth-page">
<main id="main" class="auth-split">
    <div class="auth-visual" style="--bg: url('<?= e(asset('images/listings/penthouse-living.jpg')) ?>')">
        <a class="logo logo-light" href="<?= e(url('/')) ?>"><span class="logo-mark" aria-hidden="true"></span><?= e(site_name()) ?></a>
        <blockquote>
            <p>“E shita banesën në Fushë Kosovë brenda tre javësh. Mesazhet nga blerësit i kisha të gjitha në një vend.”</p>
            <footer>Blerim M., pronar</footer>
        </blockquote>
    </div>
    <div class="auth-wrap">
        <?php partial('flash') ?>
        <?= $content ?>
        <a class="back-link" href="<?= e(url('/')) ?>"><?= icon('arrow-left') ?>Kthehu te faqja</a>
    </div>
</main>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
