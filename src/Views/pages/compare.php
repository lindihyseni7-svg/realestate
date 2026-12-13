<?php
/** @var array $listings @var array $amenities @var array $allAmenities */
$rows = [
    'Çmimi' => static fn ($l) => money($l['price'], $l['purpose']),
    'Çmimi për m²' => static fn ($l) => $l['purpose'] === 'sale' && $l['area_m2'] ? number((float) $l['price'] / (int) $l['area_m2']) . ' €' : '–',
    'Qëllimi' => static fn ($l) => purpose_label($l['purpose']),
    'Kategoria' => static fn ($l) => $l['type_name'],
    'Qyteti' => static fn ($l) => $l['location_name'],
    'Sipërfaqja' => static fn ($l) => $l['area_m2'] ? number($l['area_m2']) . ' m²' : '–',
    'Dhoma gjumi' => static fn ($l) => (int) $l['has_rooms'] === 1 && $l['bedrooms'] !== null ? ((int) $l['bedrooms'] === 0 ? 'Garsonierë' : (string) $l['bedrooms']) : '–',
    'Banjo' => static fn ($l) => $l['bathrooms'] ? (string) $l['bathrooms'] : '–',
    'Kati' => static fn ($l) => $l['floor'] === null ? '–' : ((int) $l['floor'] === 0 ? 'Përdhesë' : (string) $l['floor']),
    'Ashensor' => static fn ($l) => (int) $l['has_elevator'] === 1 ? 'Po' : 'Jo',
    'Viti i ndërtimit' => static fn ($l) => $l['year_built'] ?: '–',
    'E verifikuar' => static fn ($l) => (int) $l['is_verified'] === 1 ? 'Po' : 'Jo',
    'Kontakti' => static fn ($l) => $l['agency_name'] ?: 'Pronar privat',
];
// Highlight the best value in the rows where "best" is clear.
$best = [];
if (count($listings) > 1) {
    $sale = array_filter($listings, static fn ($l) => $l['purpose'] === 'sale' && $l['area_m2']);
    if (count($sale) > 1) {
        $ppm = array_map(static fn ($l) => (float) $l['price'] / (int) $l['area_m2'], $sale);
        $best['Çmimi për m²'] = array_search(min($ppm), $ppm, true);
    }
    $areas = array_map(static fn ($l) => (int) $l['area_m2'], $listings);
    $best['Sipërfaqja'] = array_search(max($areas), $areas, true);
}
?>
<div class="container page">
    <div class="page-head page-head-row">
        <div>
            <h1>Krahaso pronat</h1>
            <p class="muted">Deri në katër prona krah për krah. Shtoni prona me butonin <?= icon('git-compare-arrows', 'icon icon-inline') ?> te çdo pronë.</p>
        </div>
        <?php if ($listings): ?><button class="btn btn-ghost btn-sm" type="button" data-compare-clear><?= icon('x') ?>Pastro krahasimin</button><?php endif; ?>
    </div>
    <div data-compare-page>
    <?php if (!$listings): ?>
        <?php partial('empty', ['icon' => 'git-compare-arrows', 'title' => 'Nuk keni zgjedhur prona për krahasim', 'text' => 'Klikoni ikonën e krahasimit te kartat e pronave, pastaj kthehuni këtu.', 'action' => ['/properties', 'Shfleto pronat']]) ?>
    <?php else: ?>
        <div class="compare-scroll">
            <table class="compare-table">
                <thead>
                    <tr>
                        <th scope="col"><span class="sr-only">Karakteristika</span></th>
                        <?php foreach ($listings as $l): ?>
                            <th scope="col">
                                <a href="<?= e(listing_url($l)) ?>" class="compare-head">
                                    <img src="<?= e(upload_url($l['cover'])) ?>" alt="" loading="lazy">
                                    <span><?= e($l['title']) ?></span>
                                </a>
                                <button class="link-btn" type="button" data-compare-remove="<?= (int) $l['id'] ?>"><?= icon('x') ?>Hiqe</button>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $label => $fn): ?>
                        <tr>
                            <th scope="row"><?= e($label) ?></th>
                            <?php foreach ($listings as $key => $l): ?>
                                <td<?= isset($best[$label]) && $best[$label] === $key ? ' class="is-best"' : '' ?>><?= e((string) $fn($l)) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($allAmenities as $amenity): ?>
                        <tr>
                            <th scope="row"><?= e($amenity) ?></th>
                            <?php foreach ($listings as $l): ?>
                                <td><?= in_array($amenity, $amenities[$l['id']] ?? [], true) ? icon('check', 'icon icon-yes') . '<span class="sr-only">Po</span>' : '<span class="muted">–</span>' ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    </div>
</div>
