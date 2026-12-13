<?php /** @var array $agencies @var array $agents */ ?>
<div class="container page">
    <div class="page-head">
        <p class="eyebrow">Partnerët</p>
        <h1>Agjencitë dhe agjentët</h1>
        <p class="lead">Agjenci të patundshmërive në gjithë Kosovën. Agjencitë e verifikuara kanë dokumentet e regjistrimit të kontrolluara nga ekipi ynë.</p>
    </div>
    <div class="agency-grid agency-grid-lg">
        <?php foreach ($agencies as $agency): ?>
            <?php partial('agency-card', ['agency' => $agency]) ?>
        <?php endforeach; ?>
    </div>

    <section class="section-tight" id="agents">
        <div class="section-head"><h2>Agjentët</h2></div>
        <div class="agent-grid">
            <?php foreach ($agents as $agent): ?>
                <?php partial('agent-card', ['agent' => $agent]) ?>
            <?php endforeach; ?>
        </div>
    </section>
</div>
