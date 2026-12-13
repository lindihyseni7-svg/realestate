<?php
/** @var int $days @var array $totals @var array $series @var array $byCity @var array $byType @var array $topListings @var array $owners */
$labels = ['views' => 'Shikime të pronave', 'users' => 'Përdorues të rinj', 'listings' => 'Prona të reja', 'messages' => 'Mesazhe', 'inquiries' => 'Kërkesa nga formularët'];
$maxCity = max(1, ...array_map(static fn ($r) => (int) $r['total'], $byCity ?: [['total' => 1]]));
$maxType = max(1, ...array_map(static fn ($r) => (int) $r['total'], $byType ?: [['total' => 1]]));
$ownerTotal = max(1, (int) $owners['private_owners'] + (int) $owners['agents']);
?>
<div class="toolbar">
    <nav class="tabs" aria-label="Periudha">
        <?php foreach ([7 => '7 ditë', 30 => '30 ditë', 90 => '90 ditë'] as $d => $label): ?>
            <a href="<?= e(url('/admin/analytics?days=' . $d)) ?>"<?= $days === $d ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
</div>

<div class="kpis">
    <?php foreach ($labels as $key => $label): if ($key === 'inquiries') continue; ?>
        <div class="kpi"><span class="kpi-label"><?= e($label) ?></span><strong><?= number(array_sum($series[$key])) ?></strong><span class="kpi-note">në <?= $days ?> ditët e fundit</span></div>
    <?php endforeach; ?>
</div>

<div class="dash-grid dash-grid-even">
    <?php foreach ($labels as $key => $label): ?>
        <section class="panel<?= $key === 'views' ? ' span-2' : '' ?>">
            <div class="panel-head"><h2><?= e($label) ?></h2><span class="muted"><?= number(array_sum($series[$key])) ?> gjithsej</span></div>
            <?php partial('bar-chart', ['series' => $series[$key], 'label' => $label . ' për ditë']) ?>
        </section>
    <?php endforeach; ?>
</div>

<div class="dash-grid dash-grid-even">
    <section class="panel">
        <div class="panel-head"><h2>Pronat sipas qytetit</h2></div>
        <div class="hbars">
            <?php foreach ($byCity as $c): ?>
                <div class="hbar">
                    <span class="hbar-label"><?= e($c['name']) ?></span>
                    <span class="hbar-track"><span style="width: <?= round((int) $c['total'] / $maxCity * 100, 1) ?>%"></span></span>
                    <span class="hbar-value"><?= (int) $c['total'] ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Pronat sipas kategorisë</h2></div>
        <div class="hbars">
            <?php foreach ($byType as $t): ?>
                <div class="hbar">
                    <span class="hbar-label"><?= e($t['name']) ?></span>
                    <span class="hbar-track"><span style="width: <?= round((int) $t['total'] / $maxType * 100, 1) ?>%"></span></span>
                    <span class="hbar-value"><?= (int) $t['total'] ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="split-bar" aria-label="Pronarë privatë kundrejt agjencive">
            <span style="width: <?= round((int) $owners['private_owners'] / $ownerTotal * 100, 1) ?>%"></span>
        </div>
        <p class="muted small"><strong><?= (int) $owners['private_owners'] ?></strong> nga pronarë privatë · <strong><?= (int) $owners['agents'] ?></strong> nga agjentë</p>
    </section>
</div>

<section class="panel panel-flush">
    <div class="panel-head panel-head-pad"><h2>Çmimi mesatar i shitjes për m²</h2></div>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Qyteti</th><th class="num">Në shitje</th><th class="num">Me qira</th><th class="num">€ / m² (shitje)</th></tr></thead>
        <tbody>
        <?php foreach ($byCity as $c): ?>
            <tr><td><strong><?= e($c['name']) ?></strong></td><td class="num"><?= (int) $c['sale'] ?></td><td class="num"><?= (int) $c['rent'] ?></td><td class="num"><?= $c['avg_m2'] ? number($c['avg_m2']) . ' €' : '<span class="muted">–</span>' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>

<section class="panel panel-flush">
    <div class="panel-head panel-head-pad"><h2>10 pronat më të kërkuara</h2></div>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Prona</th><th class="num">Shikime 7 ditë</th><th class="num">Gjithsej</th><th class="num">Ruajtje</th><th class="num">Kontakte</th><th class="num">Konvertimi</th></tr></thead>
        <tbody>
        <?php foreach ($topListings as $l): ?>
            <tr>
                <td><a href="<?= e(url('/admin/listings/' . (int) $l['id'])) ?>"><strong><?= e($l['title']) ?></strong></a><span class="muted block"><?= e(money($l['price'], $l['purpose'])) ?></span></td>
                <td class="num"><?= number($l['views_7']) ?></td>
                <td class="num"><?= number($l['views']) ?></td>
                <td class="num"><?= (int) $l['favorites'] ?></td>
                <td class="num"><?= (int) $l['leads'] ?></td>
                <td class="num"><?= $l['views'] ? number_format((int) $l['leads'] / (int) $l['views'] * 100, 1, ',', '.') . '%' : '–' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
