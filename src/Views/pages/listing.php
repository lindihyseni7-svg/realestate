<?php
/** @var array $listing @var array $images @var array $amenities @var array $similar @var array $priceHistory @var array $favorites @var bool $isOwner @var ?int $conversationId @var ?array $ownerStats */
use RealEstate\Repositories\ListingRepository;
use RealEstate\Repositories\ReportRepository;

$withMap = true;
$errors = errors();
$sent = flash('inquiry') === 'sent';
$isRent = $listing['purpose'] === 'rent';
$hasRooms = (int) $listing['has_rooms'] === 1;
$saved = in_array((int) $listing['id'], $favorites, true);
$facts = array_filter([
    'Çmimi' => money($listing['price'], $listing['purpose']),
    'Kategoria' => $listing['type_name'],
    'Qëllimi' => purpose_label($listing['purpose']),
    'Statusi' => ListingRepository::STATUSES[$listing['status']],
    'Sipërfaqja' => $listing['area_m2'] ? number($listing['area_m2']) . ' m²' : null,
    'Çmimi për m²' => !$isRent && $listing['area_m2'] ? number((float) $listing['price'] / (int) $listing['area_m2']) . ' €' : null,
    'Dhoma gjumi' => $hasRooms && $listing['bedrooms'] !== null ? ((int) $listing['bedrooms'] === 0 ? 'Garsonierë' : (string) $listing['bedrooms']) : null,
    'Banjo' => $listing['bathrooms'] ? (string) $listing['bathrooms'] : null,
    'Kati' => $listing['floor'] === null ? null : ((int) $listing['floor'] === 0 ? 'Përdhesë' : (string) $listing['floor']),
    'Ashensor' => $listing['floor'] !== null ? ((int) $listing['has_elevator'] === 1 ? 'Po' : 'Jo') : null,
    'Viti i ndërtimit' => $listing['year_built'] ? (string) $listing['year_built'] : null,
    'Qyteti' => $listing['location_name'],
    'Publikuar' => date_sq($listing['created_at']),
    'Shikime' => number($listing['views']),
    'Kodi' => 'RKS-' . str_pad((string) $listing['id'], 5, '0', STR_PAD_LEFT),
]);
$firstPrice = $priceHistory ? (float) $priceHistory[0]['price'] : (float) $listing['price'];
$drop = $firstPrice > (float) $listing['price'] ? $firstPrice - (float) $listing['price'] : 0;
$lat = $listing['latitude'] ?? null;
$lng = $listing['longitude'] ?? null;
$contactName = $listing['agent_name'] ?: $listing['owner_name'];
?>
<div class="container page">
    <?php if (!ListingRepository::isPublic($listing)): ?>
        <div class="notice notice-<?= $listing['moderation'] === 'rejected' ? 'danger' : 'warn' ?>">
            <?= icon($listing['moderation'] === 'rejected' ? 'circle-x' : 'clock') ?>
            <div>
                <?php if ($listing['moderation'] === 'pending'): ?>
                    <strong>Kjo pronë pret aprovimin.</strong> E shihni vetëm ju<?= is_staff() ? ' dhe administratorët' : '' ?>. Do të shfaqet publikisht pasi ta aprovojë administratori.
                <?php elseif ($listing['moderation'] === 'rejected'): ?>
                    <strong>Kjo pronë u refuzua.</strong> <?= e($listing['moderation_note'] ?? '') ?> Ndryshojeni dhe ruajeni që të shqyrtohet përsëri.
                <?php else: ?>
                    <strong>Kjo pronë është shënuar si e shitur / e dhënë</strong> dhe nuk shfaqet në kërkim.
                <?php endif; ?>
            </div>
            <?php if ($isOwner): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/account/listings/' . (int) $listing['id'])) ?>"><?= icon('pencil') ?>Ndrysho</a><?php endif; ?>
            <?php if (is_staff()): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/listings/' . (int) $listing['id'])) ?>"><?= icon('shield') ?>Hap në admin</a><?php endif; ?>
        </div>
    <?php endif; ?>

    <nav class="breadcrumbs" aria-label="Rruga">
        <a href="<?= e(url('/')) ?>">Ballina</a><span aria-hidden="true">/</span>
        <a href="<?= e(url('/properties?purpose=' . $listing['purpose'])) ?>"><?= $isRent ? 'Qira' : 'Shitje' ?></a><span aria-hidden="true">/</span>
        <a href="<?= e(url('/properties?purpose=' . $listing['purpose'] . '&location=' . (int) $listing['location_id'])) ?>"><?= e($listing['location_name']) ?></a><span aria-hidden="true">/</span>
        <a href="<?= e(url('/properties?purpose=' . $listing['purpose'] . '&type=' . (int) $listing['type_id'])) ?>"><?= e($listing['type_plural']) ?></a>
    </nav>

    <header class="listing-head">
        <div>
            <div class="listing-badges">
                <span class="pill"><?= e(purpose_label($listing['purpose'])) ?></span>
                <?php if ((int) $listing['is_verified'] === 1): ?><span class="pill pill-verified"><?= icon('badge-check') ?>E verifikuar nga administratori</span><?php endif; ?>
                <?php if ($listing['status'] === 'reserved'): ?><span class="pill pill-warn">E rezervuar</span><?php endif; ?>
                <?php if ($drop > 0): ?><span class="pill pill-deal"><?= icon('trending-down') ?>Çmimi u ul <?= number($drop) ?> €</span><?php endif; ?>
            </div>
            <h1><?= e($listing['title']) ?></h1>
            <p class="card-place"><?= icon('map-pin') ?><?= e($listing['address']) ?></p>
        </div>
        <div class="listing-price">
            <strong><?= e(money($listing['price'], $listing['purpose'])) ?></strong>
            <?php if (!$isRent && $listing['area_m2'] && $hasRooms): ?><span class="muted"><?= number((float) $listing['price'] / (int) $listing['area_m2']) ?> € për m²</span><?php endif; ?>
            <div class="listing-tools">
                <button class="btn btn-ghost btn-sm" type="button" data-save="<?= (int) $listing['id'] ?>" aria-pressed="<?= $saved ? 'true' : 'false' ?>"><?= icon('heart') ?><span data-save-label><?= $saved ? 'E ruajtur' : 'Ruaj' ?></span></button>
                <button class="btn btn-ghost btn-sm" type="button" data-compare="<?= (int) $listing['id'] ?>" aria-pressed="false"><?= icon('git-compare-arrows') ?><span data-compare-label>Krahaso</span></button>
                <button class="btn btn-ghost btn-sm" type="button" data-share><?= icon('share-2') ?><span data-share-label>Shpërndaj</span></button>
            </div>
        </div>
    </header>

    <div class="gallery" data-gallery>
        <figure class="gallery-main">
            <img src="<?= e(upload_url($images[0]['path'] ?? null)) ?>" alt="<?= e($listing['title']) ?>" width="1200" height="800" data-gallery-main fetchpriority="high">
            <?php if (count($images) > 1): ?>
                <figcaption class="gallery-count"><?= icon('image') ?><span data-gallery-index>1</span> / <?= count($images) ?></figcaption>
                <button class="gallery-nav gallery-prev" type="button" data-gallery-prev><?= icon('chevron-left') ?><span class="sr-only">Fotoja e mëparshme</span></button>
                <button class="gallery-nav gallery-next" type="button" data-gallery-next><?= icon('chevron-right') ?><span class="sr-only">Fotoja tjetër</span></button>
            <?php endif; ?>
        </figure>
        <?php if (count($images) > 1): ?>
            <div class="gallery-thumbs">
                <?php foreach ($images as $i => $image): ?>
                    <button type="button" data-gallery-thumb="<?= e(upload_url($image['path'])) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>>
                        <img src="<?= e(upload_url($image['path'])) ?>" alt="Fotoja <?= $i + 1 ?>" loading="lazy" width="160" height="110">
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="listing-layout">
        <div class="listing-body">
            <ul class="facts facts-lg">
                <li><?= icon('building-2') ?><?= e($listing['type_name']) ?></li>
                <?php if ($hasRooms && $listing['bedrooms'] !== null): ?><li><?= icon('bed-double') ?><?= (int) $listing['bedrooms'] === 0 ? 'Garsonierë' : (int) $listing['bedrooms'] . ' dhoma gjumi' ?></li><?php endif; ?>
                <?php if ($listing['bathrooms']): ?><li><?= icon('bath') ?><?= (int) $listing['bathrooms'] ?> banjo</li><?php endif; ?>
                <?php if ($listing['area_m2']): ?><li><?= icon('ruler') ?><?= number($listing['area_m2']) ?> m²</li><?php endif; ?>
                <?php if ($listing['floor'] !== null): ?><li><?= icon('layers') ?><?= (int) $listing['floor'] === 0 ? 'Përdhesë' : 'Kati ' . (int) $listing['floor'] ?></li><?php endif; ?>
                <?php if ((int) $listing['has_elevator'] === 1): ?><li><?= icon('arrow-up-down') ?>Ashensor</li><?php endif; ?>
            </ul>

            <section class="block">
                <h2>Përshkrimi</h2>
                <?php foreach (preg_split('/\n\s*\n/', trim((string) $listing['description'])) as $paragraph): ?>
                    <p><?= nl2br(e($paragraph)) ?></p>
                <?php endforeach; ?>
            </section>

            <section class="block">
                <h2>Të dhënat e pronës</h2>
                <dl class="detail-table">
                    <?php foreach ($facts as $label => $value): ?>
                        <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </section>

            <?php if ($amenities): ?>
                <section class="block">
                    <h2>Karakteristikat</h2>
                    <ul class="amenities">
                        <?php foreach ($amenities as $amenity): ?><li><?= icon('check') ?><?= e($amenity['name']) ?></li><?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <section class="block">
                <h2>Lokacioni</h2>
                <p class="muted"><?= e($listing['address']) ?><?= $lat ? '' : ' · Shfaqet qendra e qytetit, pronari nuk ka shënuar vendin e saktë.' ?></p>
                <div class="map-box map-box-sm" data-map="listing-location" data-map-zoom="<?= $lat ? 15 : 12 ?>"></div>
                <?php
                $point = ['lat' => $lat, 'lng' => $lng, 'slug' => $listing['slug'], 'title' => $listing['title'], 'price' => $listing['price'], 'purpose' => $listing['purpose'], 'type_name' => $listing['type_name'], 'location_name' => $listing['location_name'], 'cover' => $images[0]['path'] ?? null];
                if (!$lat) {
                    $point['lat'] = $listing['location_lat'] ?? 42.66;
                    $point['lng'] = $listing['location_lng'] ?? 21.16;
                }
                partial('map-data', ['points' => [$point], 'id' => 'listing-location']);
                ?>
            </section>

            <?php if (count($priceHistory) > 1): ?>
                <section class="block">
                    <h2>Historiku i çmimit</h2>
                    <ol class="price-history">
                        <?php foreach (array_reverse($priceHistory) as $i => $row):
                            $previous = $priceHistory[count($priceHistory) - $i - 2]['price'] ?? null;
                            $change = $previous !== null ? (float) $row['price'] - (float) $previous : null; ?>
                            <li>
                                <span class="muted"><?= e(date_sq($row['recorded_at'])) ?></span>
                                <strong><?= e(money($row['price'], $listing['purpose'])) ?></strong>
                                <?php if ($change === null): ?><span class="muted">Çmimi i parë</span>
                                <?php elseif ($change < 0): ?><span class="price-down"><?= icon('trending-down') ?><?= number(abs($change)) ?> € (<?= round(abs($change) / (float) $previous * 100, 1) ?>%)</span>
                                <?php else: ?><span class="price-up"><?= icon('trending-up') ?><?= number($change) ?> €</span><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </section>
            <?php endif; ?>

            <?php if (!$isRent): ?>
                <section class="block">
                    <h2>Sa do të paguani në muaj?</h2>
                    <?php partial('mortgage', ['price' => $listing['price']]) ?>
                </section>
            <?php endif; ?>

            <details class="report" id="report">
                <summary><?= icon('flag') ?>Raporto këtë shpallje</summary>
                <form method="post" action="<?= e(url('/properties/' . $listing['slug'] . '/report')) ?>" class="report-form">
                    <?= csrf_field() ?><?= honeypot_field() ?>
                    <fieldset class="field">
                        <legend class="field-label">Arsyeja</legend>
                        <?php foreach (ReportRepository::REASONS as $key => $label): ?>
                            <label class="check"><input type="radio" name="reason" value="<?= $key ?>" required><?= e($label) ?></label>
                        <?php endforeach; ?>
                    </fieldset>
                    <label class="field"><span class="field-label">Detaje <em>(opsionale)</em></span><textarea name="message" rows="3" maxlength="1000"></textarea></label>
                    <button class="btn btn-ghost btn-sm" type="submit">Dërgo raportimin</button>
                </form>
            </details>
        </div>

        <aside class="listing-aside" id="contact">
            <div class="contact-card">
                <?php if ($listing['agent_id']): ?>
                    <p class="agent-label">Agjenti</p>
                    <div class="contact-person">
                        <?= avatar($listing['agent_name'], $listing['agent_photo'] ?? null, 'avatar avatar-lg') ?>
                        <div>
                            <strong><a href="<?= e(url('/agents/' . $listing['agent_slug'])) ?>"><?= e($listing['agent_name']) ?></a></strong>
                            <?php if ($listing['agency_name']): ?><a class="muted" href="<?= e(url('/agencies/' . $listing['agency_slug'])) ?>"><?= e($listing['agency_name']) ?></a><?php endif; ?>
                        </div>
                    </div>
                    <div class="contact-actions">
                        <?php if ($listing['agent_phone']): ?><a class="btn btn-ghost" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $listing['agent_phone'])) ?>"><?= icon('phone') ?><?= e($listing['agent_phone']) ?></a><?php endif; ?>
                    </div>

                    <?php if ($sent): ?>
                        <div class="inquiry-done" role="status">
                            <?= icon('circle-check') ?>
                            <h2>Kërkesa u dërgua</h2>
                            <p class="muted"><?= e($listing['agent_name']) ?> do t’ju kontaktojë, zakonisht brenda ditës.</p>
                        </div>
                    <?php else: ?>
                        <form class="inquiry" method="post" action="<?= e(url('/properties/' . $listing['slug'] . '/inquire')) ?>" novalidate data-once>
                            <h2>Cakto një vizitë</h2>
                            <?php if (isset($errors['form'])): ?><p class="field-error"><?= e($errors['form']) ?></p><?php endif; ?>
                            <?= csrf_field() ?><?= honeypot_field() ?>
                            <?php $me = auth_user(); ?>
                            <label class="field"><span class="field-label">Emri dhe mbiemri</span><input name="name" value="<?= e(old('name', $me['name'] ?? '')) ?>" required autocomplete="name"<?= isset($errors['name']) ? ' aria-invalid="true"' : '' ?>><?= field_error('name') ?></label>
                            <label class="field"><span class="field-label">Email</span><input type="email" name="email" value="<?= e(old('email', $me['email'] ?? '')) ?>" required autocomplete="email"<?= isset($errors['email']) ? ' aria-invalid="true"' : '' ?>><?= field_error('email') ?></label>
                            <div class="field-pair">
                                <label class="field"><span class="field-label">Telefoni <em>(opsional)</em></span><input type="tel" name="phone" value="<?= e(old('phone')) ?>" autocomplete="tel"><?= field_error('phone') ?></label>
                                <label class="field"><span class="field-label">Data e vizitës <em>(opsionale)</em></span><input type="date" name="preferred_date" value="<?= e(old('preferred_date')) ?>" min="<?= date('Y-m-d') ?>"><?= field_error('preferred_date') ?></label>
                            </div>
                            <label class="field"><span class="field-label">Mesazhi</span><textarea name="message" rows="4" required<?= isset($errors['message']) ? ' aria-invalid="true"' : '' ?>><?= e(old('message', 'Përshëndetje, jam i/e interesuar për këtë pronë dhe do të doja ta shoh.')) ?></textarea><?= field_error('message') ?></label>
                            <button class="btn btn-primary btn-block" type="submit"><?= icon('calendar-check') ?>Dërgo kërkesën</button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="agent-label">Pronari</p>
                    <div class="contact-person">
                        <?= avatar((string) $listing['owner_name'], null, 'avatar avatar-lg') ?>
                        <div>
                            <strong><?= e($listing['owner_name']) ?></strong>
                            <span class="muted">Pronar privat · në platformë që nga <?= e(date_sq($listing['owner_since'])) ?></span>
                            <?php if ($ownerStats): ?><span class="muted"><?= $ownerStats['listings'] ?> prona aktive</span><?php endif; ?>
                        </div>
                    </div>
                    <?php if ($isOwner): ?>
                        <p class="muted">Kjo është prona juaj.</p>
                        <a class="btn btn-primary btn-block" href="<?= e(url('/account/listings/' . (int) $listing['id'])) ?>"><?= icon('pencil') ?>Ndrysho pronën</a>
                    <?php elseif (!auth_user()): ?>
                        <p class="muted">Kyçuni për t’i shkruar pronarit dhe për të parë numrin e telefonit.</p>
                        <a class="btn btn-primary btn-block" href="<?= e(url('/login')) ?>"><?= icon('message-square') ?>Kyçu dhe shkruaji</a>
                        <a class="btn btn-ghost btn-block" href="<?= e(url('/register')) ?>">Krijo llogari falas</a>
                    <?php else: ?>
                        <?php if ($listing['owner_phone']): ?><a class="btn btn-ghost btn-block" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $listing['owner_phone'])) ?>"><?= icon('phone') ?><?= e($listing['owner_phone']) ?></a><?php endif; ?>
                        <?php if ($conversationId): ?>
                            <a class="btn btn-primary btn-block" href="<?= e(url('/account/messages/' . $conversationId)) ?>"><?= icon('message-square') ?>Vazhdo bisedën</a>
                        <?php else: ?>
                            <form class="inquiry" method="post" action="<?= e(url('/properties/' . $listing['slug'] . '/message')) ?>" data-once>
                                <?= csrf_field() ?>
                                <h2>Shkruaji pronarit</h2>
                                <label class="field"><span class="sr-only">Mesazhi</span><textarea name="body" rows="4" required minlength="5" maxlength="2000"<?= isset($errors['body']) ? ' aria-invalid="true"' : '' ?>><?= e(old('body', 'Përshëndetje, a është prona ende në dispozicion? Kur mund ta shoh?')) ?></textarea><?= field_error('body') ?></label>
                                <button class="btn btn-primary btn-block" type="submit"><?= icon('send') ?>Dërgo mesazhin</button>
                                <p class="fine-print">Mesazhi dhe përgjigja ruhen te “Mesazhet” në panelin tuaj.</p>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <a class="aside-link" href="<?= e(url('/mortgage?price=' . (int) $listing['price'])) ?>"><?= icon('calculator') ?>Hap kalkulatorin e plotë të kredisë</a>
        </aside>
    </div>

    <?php if ($similar): ?>
        <section class="section-tight">
            <div class="section-head">
                <h2>Prona të ngjashme</h2>
                <a class="link-arrow" href="<?= e(url('/properties?purpose=' . $listing['purpose'] . '&type=' . (int) $listing['type_id'])) ?>">Më shumë<?= icon('arrow-right') ?></a>
            </div>
            <?php partial('listing-grid', ['listings' => $similar, 'favorites' => $favorites]) ?>
        </section>
    <?php endif; ?>
</div>
