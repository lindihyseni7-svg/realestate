<?php
/** @var array $featured @var array $latest @var array $cities @var array $typeTiles @var array $agencies @var array $types @var array $locations @var array $points @var array $totals @var array $favorites @var array $reduced */
$withMap = true;
$liveCities = array_values(array_filter($cities, static fn ($c) => (int) $c['total'] > 0));
?>
<section class="hero">
    <img class="hero-bg" src="<?= e(asset('images/hero-villa-2560.jpg')) ?>"
         srcset="<?= e(asset('images/hero-villa-1600.jpg')) ?> 1600w, <?= e(asset('images/hero-villa-2560.jpg')) ?> 2560w, <?= e(asset('images/hero-villa-3840.jpg')) ?> 3840w"
         sizes="100vw" width="3840" height="2560" alt="" fetchpriority="high">
    <div class="container hero-inner">
        <p class="eyebrow eyebrow-light">Prona në të gjithë Kosovën</p>
        <h1>Gjej pronën që e quan shtëpi.</h1>
        <p class="hero-sub">Banesa, shtëpi, toka dhe lokale për shitje dhe me qira, nga pronarë privatë dhe agjenci të verifikuara.</p>

        <form class="search-panel" action="<?= e(url('/properties')) ?>" method="get" role="search">
            <div class="segmented" role="radiogroup" aria-label="Qëllimi">
                <label><input type="radio" name="purpose" value="sale" checked><span>Shitje</span></label>
                <label><input type="radio" name="purpose" value="rent"><span>Qira</span></label>
            </div>
            <div class="search-fields">
                <label class="field">
                    <span class="field-label">Lokacioni</span>
                    <select name="location">
                        <option value="">Të gjitha qytetet</option>
                        <?php foreach ($locations as $loc): ?><option value="<?= (int) $loc['id'] ?>"><?= e($loc['name']) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span class="field-label">Kategoria</span>
                    <select name="type">
                        <option value="">Çdo kategori</option>
                        <?php foreach ($types as $type): ?><option value="<?= (int) $type['id'] ?>"><?= e($type['plural']) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span class="field-label">Çmimi deri në</span>
                    <select name="max_price">
                        <option value="">Pa kufi</option>
                        <?php foreach ([500 => '500 € / muaj', 1000 => '1.000 € / muaj', 50000 => '50.000 €', 100000 => '100.000 €', 150000 => '150.000 €', 250000 => '250.000 €', 500000 => '500.000 €'] as $value => $label): ?>
                            <option value="<?= $value ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="btn btn-primary btn-lg" type="submit"><?= icon('search') ?>Kërko</button>
            </div>
        </form>

        <ul class="hero-stats">
            <li><strong><?= number($totals['live_listings']) ?></strong> prona aktive</li>
            <li><strong><?= count($liveCities) ?></strong> qytete</li>
            <li><strong><?= number($totals['verified_listings']) ?></strong> të verifikuara</li>
            <li><strong><?= number($totals['agencies']) ?></strong> agjenci</li>
        </ul>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Kategoritë</p>
                <h2>Çfarë po kërkoni?</h2>
            </div>
        </div>
        <div class="type-grid">
            <?php foreach ($typeTiles as $tile): ?>
                <a class="type-tile" href="<?= e(url('/properties?type=' . (int) $tile['id'])) ?>">
                    <img src="<?= e(upload_url($tile['cover'])) ?>" alt="" loading="lazy" width="400" height="300">
                    <span class="type-tile-label">
                        <span class="type-tile-icon"><?= icon($tile['icon']) ?></span>
                        <strong><?= e($tile['plural']) ?></strong>
                        <span><?= (int) $tile['total'] === 1 ? '1 pronë' : (int) $tile['total'] . ' prona' ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Të përzgjedhura</p>
                <h2>Prona të përzgjedhura këtë javë</h2>
            </div>
            <a class="link-arrow" href="<?= e(url('/properties?sort=popular')) ?>">Shiko të gjitha<?= icon('arrow-right') ?></a>
        </div>
        <?php partial('listing-grid', ['listings' => $featured, 'favorites' => $favorites, 'reduced' => $reduced]) ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Lokacionet</p>
                <h2>Qytetet më të kërkuara</h2>
            </div>
            <a class="link-arrow" href="<?= e(url('/map')) ?>">Hap hartën<?= icon('arrow-right') ?></a>
        </div>
        <div class="city-grid">
            <?php foreach (array_slice($cities, 0, 8) as $i => $city): ?>
                <a class="city-card<?= $i === 0 ? ' city-card-lg' : '' ?>" href="<?= e(url('/properties?location=' . (int) $city['id'])) ?>">
                    <img src="<?= e(upload_url($city['image'])) ?>" alt="" loading="lazy" width="600" height="400">
                    <span class="city-card-body">
                        <strong><?= e($city['name']) ?></strong>
                        <span><?= (int) $city['for_sale'] ?> në shitje · <?= (int) $city['for_rent'] ?> me qira</span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-dark">
    <div class="container split split-top">
        <div class="map-teaser">
            <div class="map-box" data-map="home-points" data-map-zoom="8" aria-label="Harta e pronave"></div>
            <?php partial('map-data', ['points' => $points, 'id' => 'home-points']) ?>
        </div>
        <div>
            <p class="eyebrow eyebrow-light">Pse <?= e(site_name()) ?></p>
            <h2>Gjithçka që ju duhet për të vendosur, në një vend.</h2>
            <ul class="feature-list">
                <li><?= icon('badge-check') ?><div><strong>Prona të verifikuara</strong><span>Administratori kontrollon dokumentet dhe shënon pronat e verifikuara.</span></div></li>
                <li><?= icon('map') ?><div><strong>Harta interaktive</strong><span>Shihni ku ndodhet çdo pronë dhe çfarë ka përreth.</span></div></li>
                <li><?= icon('git-compare-arrows') ?><div><strong>Krahasim krah për krah</strong><span>Çmimi, €/m², dhomat dhe karakteristikat e deri në katër pronave.</span></div></li>
                <li><?= icon('trending-down') ?><div><strong>Historiku i çmimit</strong><span>Shihni kur dhe sa ka rënë çmimi i një prone.</span></div></li>
                <li><?= icon('bell') ?><div><strong>Kërkime të ruajtura</strong><span>Ruani filtrat dhe shihni sa prona të reja janë shtuar që nga vizita e fundit.</span></div></li>
            </ul>
            <a class="btn btn-light" href="<?= e(url('/map')) ?>"><?= icon('map') ?>Eksploro hartën</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Të rejat</p>
                <h2>Të publikuara së fundmi</h2>
            </div>
            <a class="link-arrow" href="<?= e(url('/properties?sort=newest')) ?>">Të gjitha të rejat<?= icon('arrow-right') ?></a>
        </div>
        <div class="grid-cards grid-cards-4">
            <?php foreach (array_slice($latest, 0, 8) as $listing): ?>
                <?php partial('listing-card', ['listing' => $listing, 'favorites' => $favorites, 'reduced' => $reduced]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-head section-head-center">
            <div>
                <p class="eyebrow">Si funksionon</p>
                <h2>Kërkoni ose publikoni në pak minuta</h2>
            </div>
        </div>
        <div class="how-grid">
            <div class="how-col">
                <h3><?= icon('search') ?>Për blerës dhe qiramarrës</h3>
                <ol class="steps">
                    <li><strong>Kërkoni dhe filtroni</strong><span>Sipas qytetit, çmimit, sipërfaqes, dhomave, katit dhe ashensorit.</span></li>
                    <li><strong>Ruani dhe krahasoni</strong><span>Ruani pronat që ju pëlqejnë dhe krahasoni ato krah për krah.</span></li>
                    <li><strong>Kontaktoni direkt</strong><span>Shkruani pronarit në platformë ose caktoni vizitë me agjentin.</span></li>
                </ol>
            </div>
            <div class="how-col">
                <h3><?= icon('key-round') ?>Për pronarë</h3>
                <ol class="steps">
                    <li><strong>Krijoni llogari falas</strong><span>Mjafton emri, email-i dhe një fjalëkalim.</span></li>
                    <li><strong>Publikoni pronën</strong><span>Shtoni foto, çmimin, karakteristikat dhe vendin në hartë.</span></li>
                    <li><strong>Ndiqni interesimin</strong><span>Shikimet, ruajtjet dhe mesazhet i shihni te paneli juaj.</span></li>
                </ol>
            </div>
            <div class="cta-card">
                <img src="<?= e(asset('images/sections/keys-handover.jpg')) ?>" alt="" loading="lazy">
                <div class="cta-card-body">
                    <h3>Keni një pronë për shitje ose qira?</h3>
                    <p>Publikimi është falas. Pas aprovimit, prona juaj shfaqet në kërkim dhe në hartë.</p>
                    <a class="btn btn-primary" href="<?= e(url(auth_user() ? '/account/listings/new' : '/register')) ?>"><?= icon('plus') ?>Publiko pronën tënde</a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Partnerët</p>
                <h2>Agjenci të patundshmërive</h2>
            </div>
            <a class="link-arrow" href="<?= e(url('/agencies')) ?>">Të gjitha agjencitë<?= icon('arrow-right') ?></a>
        </div>
        <div class="agency-grid">
            <?php foreach ($agencies as $agency): ?>
                <?php partial('agency-card', ['agency' => $agency]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
