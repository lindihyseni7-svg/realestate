<?php
/** @var array $listings @var RealEstate\Core\Paginator $pager @var array $filters @var string $sort @var array $types @var array $locations @var array $agents */
$f = static fn (string $key) => $filters[$key] ?? '';
$purpose = $f('purpose');
$heading = $purpose === 'rent' ? 'Properties for rent' : ($purpose === 'sale' ? 'Properties for sale' : 'All properties');
$sorts = ['newest' => 'Newest first', 'price_asc' => 'Lowest price', 'price_desc' => 'Highest price', 'area_desc' => 'Largest first'];
$activeFilters = array_diff_key($filters, ['purpose' => true]);
?>
<div class="container page">
    <div class="page-head">
        <h1><?= e($heading) ?></h1>
        <p class="muted"><?= $pager->total === 0 ? 'No matches' : plural($pager->total, 'property', 'properties') ?></p>
    </div>

    <div class="listings-layout">
        <form class="filters" method="get" action="<?= e(url('/listings')) ?>" id="filters">
            <div class="filters-head">
                <h2>Filter</h2>
                <?php if ($activeFilters): ?><a href="<?= e(url('/listings' . ($purpose ? '?purpose=' . $purpose : ''))) ?>">Clear</a><?php endif; ?>
            </div>
            <label class="field">
                <span class="field-label">Keyword</span>
                <input type="search" name="q" value="<?= e($f('q')) ?>" placeholder="Street, area, title">
            </label>
            <fieldset class="field">
                <legend class="field-label">Looking to</legend>
                <div class="segmented segmented-small">
                    <label><input type="radio" name="purpose" value=""<?= $purpose === '' ? ' checked' : '' ?>><span>Any</span></label>
                    <label><input type="radio" name="purpose" value="sale"<?= $purpose === 'sale' ? ' checked' : '' ?>><span>Buy</span></label>
                    <label><input type="radio" name="purpose" value="rent"<?= $purpose === 'rent' ? ' checked' : '' ?>><span>Rent</span></label>
                </div>
            </fieldset>
            <label class="field">
                <span class="field-label">Location</span>
                <select name="location">
                    <option value="">Anywhere</option>
                    <?php foreach ($locations as $l): ?>
                        <option value="<?= (int) $l['id'] ?>"<?= (string) $l['id'] === $f('location') ? ' selected' : '' ?>><?= e($l['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span class="field-label">Property type</span>
                <select name="type">
                    <option value="">Any type</option>
                    <?php foreach ($types as $t): ?>
                        <option value="<?= (int) $t['id'] ?>"<?= (string) $t['id'] === $f('type') ? ' selected' : '' ?>><?= e($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="field-pair">
                <label class="field">
                    <span class="field-label">Min price</span>
                    <input type="number" name="min_price" min="0" step="any" inputmode="numeric" value="<?= e($f('min_price')) ?>" placeholder="€">
                </label>
                <label class="field">
                    <span class="field-label">Max price</span>
                    <input type="number" name="max_price" min="0" step="any" inputmode="numeric" value="<?= e($f('max_price')) ?>" placeholder="€">
                </label>
            </div>
            <label class="field">
                <span class="field-label">Bedrooms</span>
                <select name="beds">
                    <option value="">Any</option>
                    <?php foreach ([1, 2, 3, 4] as $n): ?>
                        <option value="<?= $n ?>"<?= (string) $n === $f('beds') ? ' selected' : '' ?>><?= $n ?>+</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span class="field-label">Agent</span>
                <select name="agent">
                    <option value="">Any agent</option>
                    <?php foreach ($agents as $a): ?>
                        <option value="<?= (int) $a['id'] ?>"<?= (string) $a['id'] === $f('agent') ? ' selected' : '' ?>><?= e($a['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <input type="hidden" name="sort" value="<?= e($sort) ?>">
            <button class="btn btn-primary btn-block" type="submit">Show results</button>
        </form>

        <section>
            <div class="results-bar">
                <button class="btn btn-ghost filters-toggle" type="button" data-filters-toggle><?= icon('sliders-horizontal') ?>Filters<?= $activeFilters ? ' (' . count($activeFilters) . ')' : '' ?></button>
                <?php if ($pager->total > 0): ?>
                    <span class="muted">Showing <?= $pager->from() ?>–<?= $pager->to() ?></span>
                <?php endif; ?>
                <form method="get" action="<?= e(url('/listings')) ?>" class="sort-form">
                    <?php foreach ($filters as $key => $value): ?>
                        <input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>">
                    <?php endforeach; ?>
                    <label><span class="sr-only">Sort by</span>
                        <select name="sort" data-autosubmit>
                            <?php foreach ($sorts as $key => $label): ?>
                                <option value="<?= $key ?>"<?= $key === $sort ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <noscript><button class="btn btn-ghost" type="submit">Sort</button></noscript>
                </form>
            </div>

            <?php if ($listings): ?>
                <div class="grid-cards grid-cards-2">
                    <?php foreach ($listings as $listing) partial('listing-card', ['listing' => $listing]); ?>
                </div>
                <?php partial('pagination', ['pager' => $pager]); ?>
            <?php else: ?>
                <div class="empty">
                    <h2>Nothing matches those filters</h2>
                    <p>Try a wider price range or another area. New properties are added every week.</p>
                    <a class="btn btn-ghost" href="<?= e(url('/listings')) ?>">Clear all filters</a>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
