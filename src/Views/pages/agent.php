<?php /** @var array $agent @var array $listings @var array $favorites */ ?>
<div class="container page">
    <nav class="breadcrumbs" aria-label="Rruga"><a href="<?= e(url('/agencies')) ?>">Agjencitë</a><span>/</span>
        <?php if ($agent['agency_slug']): ?><a href="<?= e(url('/agencies/' . $agent['agency_slug'])) ?>"><?= e($agent['agency_name']) ?></a><span>/</span><?php endif; ?>
        <span><?= e($agent['name']) ?></span></nav>
    <header class="profile-head">
        <?= avatar($agent['name'], $agent['photo'], 'avatar avatar-xxl') ?>
        <div>
            <h1><?= e($agent['name']) ?></h1>
            <p class="muted"><?= e($agent['title'] ?? 'Agjent') ?><?php if ($agent['agency_name']): ?> · <a href="<?= e(url('/agencies/' . $agent['agency_slug'])) ?>"><?= e($agent['agency_name']) ?></a><?php endif; ?></p>
            <p class="lead"><?= e($agent['bio']) ?></p>
            <ul class="agent-contact agent-contact-row">
                <?php if ($agent['phone']): ?><li><?= icon('phone') ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $agent['phone'])) ?>"><?= e($agent['phone']) ?></a></li><?php endif; ?>
                <li><?= icon('mail') ?><a href="mailto:<?= e($agent['email']) ?>"><?= e($agent['email']) ?></a></li>
                <?php if ($agent['languages']): ?><li><?= icon('languages') ?><?= e($agent['languages']) ?></li><?php endif; ?>
            </ul>
        </div>
    </header>
    <section class="section-tight">
        <div class="section-head"><h2><?= (int) $agent['active_listings'] ?> prona nga <?= e(explode(' ', $agent['name'])[0]) ?></h2></div>
        <?php if ($listings): ?>
            <?php partial('listing-grid', ['listings' => $listings, 'favorites' => $favorites]) ?>
        <?php else: ?>
            <p class="muted">Nuk ka prona aktive tani.</p>
        <?php endif; ?>
    </section>
</div>
