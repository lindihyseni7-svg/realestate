<?php /** @var array $listings @var array $favorites @var array $reduced */ ?>
<div class="toolbar">
    <p class="muted"><?= count($listings) ?> prona të ruajtura</p>
    <?php if (count($listings) > 1): ?><a class="btn btn-ghost" href="<?= e(url('/compare?ids=' . implode(',', array_slice(array_column($listings, 'id'), 0, 4)))) ?>"><?= icon('git-compare-arrows') ?>Krahaso 4 të parat</a><?php endif; ?>
</div>
<?php if ($listings): ?>
    <div class="panel-cards">
        <?php partial('listing-grid', ['listings' => $listings, 'favorites' => $favorites, 'reduced' => $reduced]) ?>
    </div>
<?php else: ?>
    <section class="panel"><?php partial('empty', ['icon' => 'heart', 'title' => 'Asnjë pronë e ruajtur', 'text' => 'Klikoni zemrën te një pronë për ta ruajtur këtu.', 'action' => ['/properties', 'Shfleto pronat']]) ?></section>
<?php endif; ?>
