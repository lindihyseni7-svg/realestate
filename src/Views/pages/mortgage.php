<?php /** @var int $price @var array $pricePerM2 */ ?>
<div class="container page">
    <div class="page-head">
        <p class="eyebrow">Mjete</p>
        <h1>Kalkulatori i kredisë hipotekare</h1>
        <p class="lead">Llogaritni këstin mujor sipas çmimit, paradhënies, kamatës dhe afatit. Rezultati përditësohet ndërsa shkruani.</p>
    </div>
    <div class="split split-top">
        <div class="panel panel-pad">
            <?php partial('mortgage', ['price' => $price]) ?>
            <div class="amortization" data-amortization>
                <h2>Si paguhet kredia vit pas viti</h2>
                <div class="amortization-scroll">
                    <table class="price-table">
                        <thead><tr><th>Viti</th><th>Principali</th><th>Kamata</th><th>Mbetja</th></tr></thead>
                        <tbody data-amortization-body></tbody>
                    </table>
                </div>
            </div>
        </div>
        <div>
            <h2>Çmimi mesatar për m² sipas qytetit</h2>
            <p class="muted">Nga pronat aktive në shitje në platformë.</p>
            <?php $maxM2 = max(array_column($pricePerM2, 'avg_m2') ?: [1]); ?>
            <table class="price-table">
                <thead><tr><th>Qyteti</th><th>€ / m²</th><th class="hide-sm">Prona</th></tr></thead>
                <tbody>
                    <?php foreach ($pricePerM2 as $row): ?>
                        <tr>
                            <td><a href="<?= e(url('/properties?purpose=sale&location=' . (int) $row['id'])) ?>"><?= e($row['name']) ?></a></td>
                            <td><span class="price-bar"><span style="width: <?= round($row['avg_m2'] / $maxM2 * 100) ?>%"></span></span><strong><?= number($row['avg_m2']) ?> €</strong></td>
                            <td class="hide-sm"><?= (int) $row['total'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="tip-box">
                <?= icon('lightbulb') ?>
                <div>
                    <strong>Si llogaritet kësti?</strong>
                    <p>Bankat në Kosovë zakonisht kërkojnë 20–30% paradhënie. Kësti llogaritet me formulën e anuitetit: M = P · r(1+r)<sup>n</sup> / ((1+r)<sup>n</sup> − 1), ku P është shuma e kredisë, r kamata mujore dhe n numri i kësteve.</p>
                </div>
            </div>
        </div>
    </div>
</div>
