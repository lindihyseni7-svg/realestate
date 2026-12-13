<?php /** @var array $listings */ ?>
<div class="toolbar">
    <p class="muted"><?= count($listings) ?> prona · Ndryshoni statusin direkt nga lista kur prona rezervohet ose shitet.</p>
    <a class="btn btn-primary" href="<?= e(url('/account/listings/new')) ?>"><?= icon('plus') ?>Publiko pronë</a>
</div>
<section class="panel panel-flush">
    <?php if ($listings): ?>
        <?php partial('owner-table', ['listings' => $listings]) ?>
    <?php else: ?>
        <?php partial('empty', ['icon' => 'building-2', 'title' => 'Nuk keni publikuar ende asnjë pronë', 'text' => 'Shtoni fotot, çmimin dhe vendin në hartë. Pas aprovimit, prona shfaqet në kërkim.', 'action' => ['/account/listings/new', 'Publiko pronën e parë']]) ?>
    <?php endif; ?>
</section>
