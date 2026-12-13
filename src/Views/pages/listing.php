<?php
/** @var array $listing @var array $images @var array $amenities @var array $similar */
$errors = errors();
$sent = flash('inquiry') === 'sent';
$isRent = $listing['purpose'] === 'rent';
$facts = array_filter([
    'Price' => money($listing['price'], $listing['purpose']),
    'Type' => $listing['type_name'],
    'Status' => $listing['status'] === 'reserved' ? 'Reserved' : ($isRent ? 'Available to rent' : 'For sale'),
    'Living area' => $listing['area_m2'] ? $listing['area_m2'] . ' m²' : null,
    'Price per m²' => !$isRent && $listing['area_m2'] ? money($listing['price'] / $listing['area_m2']) : null,
    'Bedrooms' => (int) $listing['bedrooms'] > 0 ? (string) $listing['bedrooms'] : null,
    'Bathrooms' => $listing['bathrooms'] !== null ? (string) $listing['bathrooms'] : null,
    'Floor' => $listing['floor'] === null ? null : ((int) $listing['floor'] === 0 ? 'Ground floor' : (string) $listing['floor']),
    'Year built' => $listing['year_built'] ? (string) $listing['year_built'] : null,
    'Area' => $listing['location_name'],
    'Reference' => 'PR-' . str_pad((string) $listing['id'], 4, '0', STR_PAD_LEFT),
]);
$cover = $images[0]['path'] ?? null;
?>
<div class="container page">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="<?= e(url('/listings')) ?>">Properties</a>
        <span aria-hidden="true">/</span>
        <a href="<?= e(url('/listings?purpose=' . $listing['purpose'])) ?>"><?= $isRent ? 'For rent' : 'For sale' ?></a>
        <?php if ($listing['location_name']): ?>
            <span aria-hidden="true">/</span>
            <a href="<?= e(url('/listings?purpose=' . $listing['purpose'] . '&location=' . (int) $listing['location_id'])) ?>"><?= e($listing['location_name']) ?></a>
        <?php endif; ?>
    </nav>

    <header class="listing-head">
        <div>
            <h1><?= e($listing['title']) ?></h1>
            <p class="card-place"><?= icon('map-pin') ?><?= e($listing['address']) ?></p>
        </div>
        <div class="listing-price">
            <?php if ($listing['status'] === 'reserved'): ?><span class="pill pill-warn">Reserved</span><?php endif; ?>
            <strong><?= e(money($listing['price'], $listing['purpose'])) ?></strong>
        </div>
    </header>

    <div class="gallery" data-gallery>
        <figure class="gallery-main">
            <img src="<?= e(upload_url($cover)) ?>" alt="<?= e($listing['title']) ?>" width="1200" height="800" data-gallery-main fetchpriority="high">
            <?php if (count($images) > 1): ?>
                <figcaption class="gallery-count"><span data-gallery-index>1</span> / <?= count($images) ?></figcaption>
                <button class="gallery-nav gallery-prev" type="button" data-gallery-prev><?= icon('chevron-left') ?><span class="sr-only">Previous photo</span></button>
                <button class="gallery-nav gallery-next" type="button" data-gallery-next><?= icon('chevron-right') ?><span class="sr-only">Next photo</span></button>
            <?php endif; ?>
        </figure>
        <?php if (count($images) > 1): ?>
            <div class="gallery-thumbs">
                <?php foreach ($images as $i => $image): ?>
                    <button type="button" data-gallery-thumb="<?= e(upload_url($image['path'])) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>>
                        <img src="<?= e(upload_url($image['path'])) ?>" alt="Photo <?= $i + 1 ?>" loading="lazy" width="160" height="110">
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="listing-layout">
        <div class="listing-body">
            <ul class="facts facts-lg">
                <li><?= e($listing['type_name']) ?></li>
                <?php if ((int) $listing['bedrooms'] > 0): ?><li><?= icon('bed-double') ?><?= plural((int) $listing['bedrooms'], 'bedroom', 'bedrooms') ?></li><?php endif; ?>
                <?php if ($listing['bathrooms'] !== null): ?><li><?= icon('bath') ?><?= plural((int) $listing['bathrooms'], 'bathroom', 'bathrooms') ?></li><?php endif; ?>
                <?php if ($listing['area_m2']): ?><li><?= icon('ruler') ?><?= (int) $listing['area_m2'] ?> m²</li><?php endif; ?>
            </ul>

            <section class="block">
                <h2>About this property</h2>
                <?php foreach (preg_split('/\n\s*\n/', trim((string) $listing['description'])) as $paragraph): ?>
                    <p><?= nl2br(e($paragraph)) ?></p>
                <?php endforeach; ?>
            </section>

            <section class="block">
                <h2>Details</h2>
                <dl class="detail-table">
                    <?php foreach ($facts as $label => $value): ?>
                        <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </section>

            <?php if ($amenities): ?>
                <section class="block">
                    <h2>Features</h2>
                    <ul class="amenities">
                        <?php foreach ($amenities as $amenity): ?>
                            <li><?= icon('check') ?><?= e($amenity['name']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>
        </div>

        <aside class="listing-aside">
            <div class="agent-card">
                <span class="avatar avatar-lg" aria-hidden="true"><?= e(mb_substr($listing['agent_name'], 0, 1) . mb_substr(strrchr($listing['agent_name'], ' ') ?: '', 1, 1)) ?></span>
                <div>
                    <p class="agent-label">Listed by</p>
                    <strong><?= e($listing['agent_name']) ?></strong>
                    <?php if ($listing['agent_agency']): ?><span class="muted"><?= e($listing['agent_agency']) ?></span><?php endif; ?>
                </div>
                <div class="agent-actions">
                    <?php if ($listing['agent_phone']): ?>
                        <a class="btn btn-ghost" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $listing['agent_phone'])) ?>"><?= icon('phone') ?><?= e($listing['agent_phone']) ?></a>
                    <?php endif; ?>
                </div>
            </div>

            <form class="inquiry" id="inquiry" method="post" action="<?= e(url('/listings/' . $listing['slug'] . '/inquire')) ?>" novalidate>
                <?php if ($sent): ?>
                    <div class="inquiry-done" role="status">
                        <?= icon('check-circle') ?>
                        <h2>Request sent</h2>
                        <p><?= e(explode(' ', $listing['agent_name'])[0]) ?> will get back to you by email or phone, usually within a working day.</p>
                    </div>
                <?php else: ?>
                    <h2>Ask about this property</h2>
                    <?php if (isset($errors['form'])): ?><p class="flash flash-error"><?= e($errors['form']) ?></p><?php endif; ?>
                    <?= csrf_field() ?>
                    <?= honeypot_field() ?>
                    <label class="field">
                        <span class="field-label">Your name</span>
                        <input name="name" value="<?= e(old('name')) ?>" autocomplete="name" required maxlength="60"<?= isset($errors['name']) ? ' aria-invalid="true"' : '' ?>>
                        <?= field_error('name') ?>
                    </label>
                    <label class="field">
                        <span class="field-label">Email</span>
                        <input type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required<?= isset($errors['email']) ? ' aria-invalid="true"' : '' ?>>
                        <?= field_error('email') ?>
                    </label>
                    <div class="field-pair">
                        <label class="field">
                            <span class="field-label">Phone <em>optional</em></span>
                            <input type="tel" name="phone" value="<?= e(old('phone')) ?>" autocomplete="tel"<?= isset($errors['phone']) ? ' aria-invalid="true"' : '' ?>>
                            <?= field_error('phone') ?>
                        </label>
                        <label class="field">
                            <span class="field-label">Viewing date <em>optional</em></span>
                            <input type="date" name="preferred_date" value="<?= e(old('preferred_date')) ?>" min="<?= date('Y-m-d') ?>"<?= isset($errors['preferred_date']) ? ' aria-invalid="true"' : '' ?>>
                            <?= field_error('preferred_date') ?>
                        </label>
                    </div>
                    <label class="field">
                        <span class="field-label">Message</span>
                        <textarea name="message" rows="4" required maxlength="2000"<?= isset($errors['message']) ? ' aria-invalid="true"' : '' ?>><?= e(old('message', "Hi, I'm interested in " . $listing['title'] . '. Is it still available?')) ?></textarea>
                        <?= field_error('message') ?>
                    </label>
                    <button class="btn btn-primary btn-block" type="submit">Send request</button>
                    <p class="fine-print">Your details go only to the listing agent.</p>
                <?php endif; ?>
            </form>
        </aside>
    </div>

    <?php if ($similar): ?>
        <section class="section-tight">
            <div class="section-head"><h2>Similar properties</h2></div>
            <div class="grid-cards">
                <?php foreach ($similar as $item) partial('listing-card', ['listing' => $item]); ?>
            </div>
        </section>
    <?php endif; ?>
</div>
