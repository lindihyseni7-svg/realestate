<?php
/** @var array $myListings @var array $stats @var array $views @var array $conversations @var array $favorites @var array $searches */
$user = auth_user();
?>
<div class="welcome">
    <div>
        <h2>Përshëndetje, <?= e($user['first_name'] ?? $user['name']) ?></h2>
        <p class="muted">Ja çfarë ka ndodhur me pronat dhe kërkimet tuaja.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('/account/listings/new')) ?>"><?= icon('plus') ?>Publiko pronë</a>
</div>

<div class="kpis">
    <a class="kpi" href="<?= e(url('/account/listings')) ?>"><span class="kpi-label">Pronat e mia</span><strong><?= $stats['listings'] ?></strong><span class="kpi-note"><?= $stats['live'] ?> publike</span></a>
    <div class="kpi"><span class="kpi-label">Shikime gjithsej</span><strong><?= number($stats['views']) ?></strong><span class="kpi-note"><?= $stats['saves'] ?> i kanë ruajtur</span></div>
    <a class="kpi" href="<?= e(url('/account/messages')) ?>"><span class="kpi-label">Mesazhe të palexuara</span><strong><?= $stats['unread'] ?></strong><span class="kpi-note">nga blerës dhe pronarë</span></a>
    <a class="kpi" href="<?= e(url('/account/searches')) ?>"><span class="kpi-label">Prona të reja për ju</span><strong><?= $stats['new_matches'] ?></strong><span class="kpi-note">nga <?= $stats['searches'] ?> kërkime të ruajtura</span></a>
</div>

<div class="dash-grid">
    <section class="panel">
        <div class="panel-head"><h2>Shikimet e pronave tuaja, 14 ditët e fundit</h2></div>
        <?php if ($stats['listings']): ?>
            <?php partial('bar-chart', ['series' => $views, 'label' => 'Shikime për ditë']) ?>
        <?php else: ?>
            <div class="empty-inline">
                <p>Kur të publikoni një pronë, këtu do të shihni sa njerëz e shikojnë çdo ditë.</p>
                <a class="btn btn-ghost" href="<?= e(url('/account/listings/new')) ?>">Publiko pronën e parë</a>
            </div>
        <?php endif; ?>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Mesazhet e fundit</h2><a href="<?= e(url('/account/messages')) ?>">Të gjitha</a></div>
        <?php if ($conversations): ?>
            <ul class="mini-list">
                <?php foreach ($conversations as $c): ?>
                    <li>
                        <a href="<?= e(url('/account/messages/' . (int) $c['id'])) ?>" class="mini-row<?= (int) $c['unread'] > 0 ? ' is-unread' : '' ?>">
                            <?= avatar($c['other_name']) ?>
                            <span><strong><?= e($c['other_name']) ?></strong><span class="muted"><?= e(mb_strimwidth($c['last_body'], 0, 60, '…')) ?></span></span>
                            <small class="muted"><?= e(time_ago($c['updated_at'])) ?></small>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted">Ende pa mesazhe. Shkruani një pronari nga faqja e pronës.</p>
        <?php endif; ?>
    </section>
</div>

<section class="panel panel-flush">
    <div class="panel-head panel-head-pad"><h2>Pronat e mia</h2><a href="<?= e(url('/account/listings')) ?>">Menaxho</a></div>
    <?php if ($myListings): ?>
        <?php partial('owner-table', ['listings' => array_slice($myListings, 0, 5)]) ?>
    <?php else: ?>
        <?php partial('empty', ['icon' => 'building-2', 'title' => 'Nuk keni publikuar ende asnjë pronë', 'text' => 'Publikimi është falas dhe zgjat pak minuta.', 'action' => ['/account/listings/new', 'Publiko pronë']]) ?>
    <?php endif; ?>
</section>

<div class="dash-grid dash-grid-even">
    <section class="panel">
        <div class="panel-head"><h2>Të preferuarat</h2><a href="<?= e(url('/account/favorites')) ?>">Të gjitha (<?= $stats['favorites'] ?>)</a></div>
        <?php if ($favorites): ?>
            <ul class="mini-list">
                <?php foreach ($favorites as $l): ?>
                    <li><a class="mini-row" href="<?= e(listing_url($l)) ?>"><img src="<?= e(upload_url($l['cover'])) ?>" alt="" loading="lazy"><span><strong><?= e($l['title']) ?></strong><span class="muted"><?= e(money($l['price'], $l['purpose'])) ?> · <?= e($l['location_name']) ?></span></span></a></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted">Klikoni zemrën te një pronë për ta ruajtur këtu.</p>
        <?php endif; ?>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Kërkimet e ruajtura</h2><a href="<?= e(url('/account/searches')) ?>">Të gjitha</a></div>
        <?php if ($searches): ?>
            <ul class="mini-list">
                <?php foreach ($searches as $s): ?>
                    <li><a class="mini-row" href="<?= e(url('/account/searches/' . (int) $s['id'])) ?>"><span class="mini-icon"><?= icon('bell') ?></span><span><strong><?= e($s['name']) ?></strong><span class="muted"><?= (int) $s['total'] ?> prona</span></span><?php if ((int) $s['new'] > 0): ?><span class="pill"><?= (int) $s['new'] ?> të reja</span><?php endif; ?></a></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted">Te faqja e kërkimit, vendosni filtrat dhe klikoni “Ruaj kërkimin”.</p>
        <?php endif; ?>
    </section>
</div>
