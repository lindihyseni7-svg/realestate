<?php
/** @var array $searches @var array $types @var array $locations */
$describe = static function (array $f) use ($types, $locations): array {
    $parts = [];
    if (!empty($f['purpose'])) $parts[] = $f['purpose'] === 'rent' ? 'Qira' : 'Shitje';
    if (!empty($f['type'])) $parts[] = $types[$f['type']] ?? '';
    if (!empty($f['location'])) $parts[] = $locations[$f['location']] ?? '';
    if (!empty($f['min_price']) || !empty($f['max_price'])) $parts[] = (!empty($f['min_price']) ? number($f['min_price']) : '0') . ' – ' . (!empty($f['max_price']) ? number($f['max_price']) . ' €' : 'pa kufi');
    if (!empty($f['min_area']) || !empty($f['max_area'])) $parts[] = ($f['min_area'] ?? '0') . '–' . ($f['max_area'] ?? '…') . ' m²';
    if (!empty($f['beds'])) $parts[] = $f['beds'] . '+ dhoma';
    if (!empty($f['elevator'])) $parts[] = 'Me ashensor';
    if (!empty($f['verified'])) $parts[] = 'Të verifikuara';
    if (!empty($f['reduced'])) $parts[] = 'Çmim i ulur';
    if (!empty($f['q'])) $parts[] = '“' . $f['q'] . '”';
    return array_filter($parts);
};
?>
<div class="toolbar">
    <p class="muted">Hapni një kërkim për të parë pronat. Numri “të reja” tregon pronat e publikuara që nga hera e fundit që e hapët.</p>
    <a class="btn btn-ghost" href="<?= e(url('/properties')) ?>"><?= icon('search') ?>Kërkim i ri</a>
</div>
<?php if ($searches): ?>
    <div class="search-list">
        <?php foreach ($searches as $s): ?>
            <article class="panel search-item">
                <div class="search-item-main">
                    <h2><a href="<?= e(url('/account/searches/' . (int) $s['id'])) ?>"><?= e($s['name']) ?></a><?php if ((int) $s['new'] > 0): ?> <span class="pill"><?= (int) $s['new'] ?> të reja</span><?php endif; ?></h2>
                    <ul class="tag-list"><?php foreach ($describe($s['filters']) as $part): ?><li><?= e($part) ?></li><?php endforeach; ?></ul>
                    <p class="muted"><?= (int) $s['total'] === 1 ? '1 pronë përputhet' : (int) $s['total'] . ' prona përputhen' ?> tani · ruajtur <?= e(time_ago($s['created_at'])) ?></p>
                </div>
                <div class="btn-row">
                    <a class="btn btn-primary" href="<?= e(url('/account/searches/' . (int) $s['id'])) ?>">Hap</a>
                    <form method="post" action="<?= e(url('/account/searches/' . (int) $s['id'] . '/delete')) ?>" data-confirm="Ta fshijmë këtë kërkim?">
                        <?= csrf_field() ?><button class="btn btn-ghost" type="submit"><?= icon('trash-2') ?><span class="sr-only">Fshi</span></button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <section class="panel"><?php partial('empty', ['icon' => 'bell', 'title' => 'Asnjë kërkim i ruajtur', 'text' => 'Te faqja e pronave, zgjidhni filtrat dhe klikoni “Ruaj kërkimin”.', 'action' => ['/properties', 'Shko te kërkimi']]) ?></section>
<?php endif; ?>
