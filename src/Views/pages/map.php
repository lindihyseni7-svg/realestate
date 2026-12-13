<?php
/** @var array $points @var array $filters @var array $types @var array $locations */
$withMap = true;
$f = static fn (string $key) => $filters[$key] ?? '';
?>
<div class="map-page">
    <form class="map-filters container" method="get" action="<?= e(url('/map')) ?>">
        <h1 class="map-title"><?= icon('map') ?>Harta e pronave</h1>
        <select name="purpose" data-autosubmit aria-label="Qëllimi">
            <option value="">Shitje dhe qira</option>
            <option value="sale"<?= $f('purpose') === 'sale' ? ' selected' : '' ?>>Shitje</option>
            <option value="rent"<?= $f('purpose') === 'rent' ? ' selected' : '' ?>>Qira</option>
        </select>
        <select name="type" data-autosubmit aria-label="Kategoria">
            <option value="">Çdo kategori</option>
            <?php foreach ($types as $type): ?><option value="<?= (int) $type['id'] ?>"<?= $f('type') === (string) $type['id'] ? ' selected' : '' ?>><?= e($type['plural']) ?></option><?php endforeach; ?>
        </select>
        <select name="location" data-autosubmit aria-label="Qyteti">
            <option value="">Gjithë Kosova</option>
            <?php foreach ($locations as $loc): ?><option value="<?= (int) $loc['id'] ?>"<?= $f('location') === (string) $loc['id'] ? ' selected' : '' ?>><?= e($loc['name']) ?></option><?php endforeach; ?>
        </select>
        <input type="number" name="max_price" value="<?= e($f('max_price')) ?>" placeholder="Çmimi max (€)" min="0" step="1000" aria-label="Çmimi maksimal">
        <button class="btn btn-primary btn-sm" type="submit">Filtro</button>
        <span class="muted map-count"><?= count($points) ?> prona</span>
        <a class="link-arrow" href="<?= e(url('/properties' . query_with([]))) ?>">Shiko si listë<?= icon('arrow-right') ?></a>
    </form>
    <div class="map-box map-box-full" data-map="map-points" data-map-zoom="9" aria-label="Harta e pronave"></div>
    <?php partial('map-data', ['points' => $points, 'id' => 'map-points']) ?>
</div>
