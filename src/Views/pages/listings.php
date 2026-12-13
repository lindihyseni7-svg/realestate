<?php
/** @var array $listings @var RealEstate\Core\Paginator $pager @var array $filters @var string $sort @var array $types @var array $locations @var array $mapPoints @var array $favorites @var array $reduced */
use RealEstate\Repositories\ListingRepository;

$f = static fn (string $key) => $filters[$key] ?? '';
$view = ($_GET['view'] ?? '') === 'map' ? 'map' : 'grid';
$withMap = $view === 'map';
$purpose = $f('purpose');
$heading = match ($purpose) { 'sale' => 'Prona në shitje', 'rent' => 'Prona me qira', default => 'Të gjitha pronat' };
if ($f('type')) {
    foreach ($types as $t) {
        if ((string) $t['id'] === $f('type')) {
            $heading = $t['plural'] . ($purpose === 'rent' ? ' me qira' : ($purpose === 'sale' ? ' në shitje' : ''));
        }
    }
}
if ($f('location')) {
    foreach ($locations as $l) {
        if ((string) $l['id'] === $f('location')) {
            $heading .= ' në ' . $l['name'];
        }
    }
}
$active = array_diff_key($filters, ['purpose' => 1]);
?>
<div class="page container">
    <div class="page-head page-head-row">
        <div>
            <nav class="breadcrumbs" aria-label="Rruga"><a href="<?= e(url('/')) ?>">Ballina</a><span>/</span><span>Prona</span></nav>
            <h1><?= e($heading) ?></h1>
            <p class="muted"><?= $pager->total === 1 ? '1 pronë' : number($pager->total) . ' prona' ?> përputhen me kërkimin.</p>
        </div>
        <div class="view-toggle" role="group" aria-label="Pamja">
            <a href="<?= e(query_with(['view' => null, 'page' => null])) ?>"<?= $view === 'grid' ? ' aria-current="page"' : '' ?>><?= icon('layout-grid') ?>Lista</a>
            <a href="<?= e(query_with(['view' => 'map', 'page' => null])) ?>"<?= $view === 'map' ? ' aria-current="page"' : '' ?>><?= icon('map') ?>Harta</a>
        </div>
    </div>

    <div class="listings-layout">
        <form class="filters" id="filters" method="get" action="<?= e(url('/properties')) ?>" data-filters>
            <?php if ($view === 'map'): ?><input type="hidden" name="view" value="map"><?php endif; ?>
            <div class="filters-head">
                <h2>Filtrat</h2>
                <?php if ($active): ?><a href="<?= e(url('/properties' . ($purpose ? '?purpose=' . $purpose : ''))) ?>">Pastro</a><?php endif; ?>
            </div>
            <div class="segmented segmented-3" role="radiogroup" aria-label="Qëllimi">
                <label><input type="radio" name="purpose" value=""<?= $purpose === '' ? ' checked' : '' ?> data-autosubmit><span>Të gjitha</span></label>
                <label><input type="radio" name="purpose" value="sale"<?= $purpose === 'sale' ? ' checked' : '' ?> data-autosubmit><span>Shitje</span></label>
                <label><input type="radio" name="purpose" value="rent"<?= $purpose === 'rent' ? ' checked' : '' ?> data-autosubmit><span>Qira</span></label>
            </div>
            <label class="field">
                <span class="field-label">Fjalë kyçe</span>
                <input type="search" name="q" value="<?= e($f('q')) ?>" placeholder="p.sh. Arbëri, tarracë, garazh">
            </label>
            <label class="field">
                <span class="field-label">Lokacioni</span>
                <select name="location" data-autosubmit>
                    <option value="">Të gjitha qytetet</option>
                    <?php foreach ($locations as $loc): ?><option value="<?= (int) $loc['id'] ?>"<?= $f('location') === (string) $loc['id'] ? ' selected' : '' ?>><?= e($loc['name']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span class="field-label">Kategoria</span>
                <select name="type" data-autosubmit>
                    <option value="">Çdo kategori</option>
                    <?php foreach ($types as $type): ?><option value="<?= (int) $type['id'] ?>"<?= $f('type') === (string) $type['id'] ? ' selected' : '' ?>><?= e($type['plural']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <fieldset class="field">
                <legend class="field-label">Çmimi (€)</legend>
                <div class="field-pair">
                    <input type="number" name="min_price" value="<?= e($f('min_price')) ?>" placeholder="Nga" min="0" step="1000" aria-label="Çmimi minimal">
                    <input type="number" name="max_price" value="<?= e($f('max_price')) ?>" placeholder="Deri" min="0" step="1000" aria-label="Çmimi maksimal">
                </div>
            </fieldset>
            <fieldset class="field">
                <legend class="field-label">Sipërfaqja (m²)</legend>
                <div class="field-pair">
                    <input type="number" name="min_area" value="<?= e($f('min_area')) ?>" placeholder="Nga" min="0" step="10" aria-label="Sipërfaqja minimale">
                    <input type="number" name="max_area" value="<?= e($f('max_area')) ?>" placeholder="Deri" min="0" step="10" aria-label="Sipërfaqja maksimale">
                </div>
            </fieldset>
            <fieldset class="field">
                <legend class="field-label">Dhoma gjumi</legend>
                <div class="chip-group">
                    <?php foreach (['' => 'Çdo', '1' => '1+', '2' => '2+', '3' => '3+', '4' => '4+'] as $value => $label): ?>
                        <label class="chip"><input type="radio" name="beds" value="<?= $value ?>"<?= $f('beds') === (string) $value ? ' checked' : '' ?> data-autosubmit><span><?= $label ?></span></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div class="field">
                <label class="check"><input type="checkbox" name="elevator" value="1"<?= $f('elevator') ? ' checked' : '' ?> data-autosubmit>Me ashensor</label>
                <label class="check"><input type="checkbox" name="verified" value="1"<?= $f('verified') ? ' checked' : '' ?> data-autosubmit>Vetëm të verifikuara</label>
                <label class="check"><input type="checkbox" name="reduced" value="1"<?= $f('reduced') ? ' checked' : '' ?> data-autosubmit>Me çmim të ulur</label>
            </div>
            <input type="hidden" name="sort" value="<?= e($sort) ?>">
            <button class="btn btn-primary btn-block" type="submit"><?= icon('search') ?>Shfaq rezultatet</button>
        </form>

        <div class="results">
            <div class="results-bar">
                <button class="btn btn-ghost btn-sm filters-toggle" type="button" data-filters-toggle aria-controls="filters" aria-expanded="false"><?= icon('sliders-horizontal') ?>Filtrat<?= $active ? ' (' . count($active) . ')' : '' ?></button>
                <?php if ($active): ?>
                    <?php if (auth_user()): ?>
                        <form method="post" action="<?= e(url('/account/searches')) ?>" class="save-search">
                            <?= csrf_field() ?>
                            <?php foreach ($filters as $key => $value): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach; ?>
                            <input type="hidden" name="name" value="<?= e($heading) ?>">
                            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('bell') ?>Ruaj kërkimin</button>
                        </form>
                    <?php else: ?>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('/login')) ?>" title="Kyçuni për ta ruajtur kërkimin"><?= icon('bell') ?>Ruaj kërkimin</a>
                    <?php endif; ?>
                <?php endif; ?>
                <form class="sort-form" method="get" action="<?= e(url('/properties')) ?>">
                    <?php foreach ($filters as $key => $value): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach; ?>
                    <?php if ($view === 'map'): ?><input type="hidden" name="view" value="map"><?php endif; ?>
                    <label><span class="sr-only">Rendit sipas</span>
                        <select name="sort" data-autosubmit>
                            <?php foreach (ListingRepository::SORT_LABELS as $key => $label): ?>
                                <option value="<?= $key ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </form>
            </div>

            <?php if ($view === 'map'): ?>
                <div class="map-box map-box-tall" data-map="listing-points" aria-label="Harta me rezultatet"></div>
                <?php partial('map-data', ['points' => $mapPoints, 'id' => 'listing-points']) ?>
                <p class="muted map-note"><?= count($mapPoints) ?> prona në hartë. Klikoni një shenjë për ta parë pronën.</p>
            <?php endif; ?>

            <?php if ($listings): ?>
                <?php partial('listing-grid', ['listings' => $listings, 'favorites' => $favorites, 'reduced' => $reduced, 'columns' => 2]) ?>
                <?php partial('pagination', ['pager' => $pager]) ?>
            <?php else: ?>
                <?php partial('empty', ['icon' => 'search-x', 'title' => 'Asnjë pronë nuk përputhet me filtrat', 'text' => 'Provoni një qytet tjetër, rrisni çmimin maksimal ose hiqni disa filtra.', 'action' => ['/properties', 'Pastro filtrat']]) ?>
            <?php endif; ?>
        </div>
    </div>
</div>
