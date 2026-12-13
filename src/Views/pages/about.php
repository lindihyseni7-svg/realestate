<?php /** @var array $totals @var array $cities */ ?>
<section class="about-hero">
    <div class="container split">
        <div>
            <p class="eyebrow">Rreth nesh</p>
            <h1>Një vend i vetëm për pronat në Kosovë.</h1>
            <p class="lead"><?= e(site_name()) ?> lidh pronarët privatë, agjencitë dhe njerëzit që kërkojnë shtëpi, lokal ose tokë. Çdo shpallje kontrollohet para se të publikohet, dhe pronat me dokumente të kontrolluara marrin shenjën “E verifikuar”.</p>
        </div>
        <img class="rounded-img" src="<?= e(asset('images/sections/about-team.jpg')) ?>" alt="Ekipi në zyrë" loading="lazy">
    </div>
</section>
<section class="section section-alt">
    <div class="container">
        <ul class="stat-row stat-row-lg">
            <li><strong><?= number($totals['live_listings']) ?></strong><span>prona aktive</span></li>
            <li><strong><?= count(array_filter($cities, static fn ($c) => (int) $c['total'] > 0)) ?></strong><span>qytete</span></li>
            <li><strong><?= number($totals['agencies']) ?></strong><span>agjenci partnere</span></li>
            <li><strong><?= number($totals['users']) ?></strong><span>përdorues të regjistruar</span></li>
        </ul>
    </div>
</section>
<section class="section">
    <div class="container values-grid">
        <div><?= icon('shield-check') ?><h3>Shpallje të kontrolluara</h3><p>Shpalljet e reja nga përdoruesit shqyrtohen nga administratori. Raportimet nga vizitorët trajtohen brenda ditës.</p></div>
        <div><?= icon('message-square') ?><h3>Kontakt direkt</h3><p>Blerësit u shkruajnë pronarëve në platformë, pa ndërmjetës dhe pa i publikuar numrat e telefonit për të gjithë.</p></div>
        <div><?= icon('chart-column') ?><h3>Të dhëna të qarta</h3><p>Çmimi për m², historiku i çmimit dhe krahasimi i pronave ju ndihmojnë të vendosni me fakte.</p></div>
    </div>
</section>
<section class="section section-dark">
    <div class="container cta-strip">
        <div>
            <h2>Gati për të publikuar pronën tuaj?</h2>
            <p>Krijoni llogari falas dhe shtoni pronën në më pak se pesë minuta.</p>
        </div>
        <a class="btn btn-light" href="<?= e(url(auth_user() ? '/account/listings/new' : '/register')) ?>"><?= icon('plus') ?>Publiko pronë</a>
    </div>
</section>
