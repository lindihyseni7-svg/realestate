<?php /** @var array $listings @var array $favorites */ ?>
<div class="container page">
    <div class="page-head">
        <h1>Pronat e ruajtura</h1>
        <p class="muted">Ruhen në këtë shfletues. <a href="<?= e(url('/register')) ?>">Krijoni llogari</a> që t’i keni në çdo pajisje; pronat e ruajtura këtu kalojnë automatikisht në llogari.</p>
    </div>
    <div data-saved-page>
        <?php if ($listings): ?>
            <?php partial('listing-grid', ['listings' => $listings, 'favorites' => []]) ?>
        <?php else: ?>
            <?php partial('empty', ['icon' => 'heart', 'title' => 'Ende nuk keni ruajtur asnjë pronë', 'text' => 'Klikoni zemrën te një pronë që ta gjeni më vonë këtu.', 'action' => ['/properties', 'Shfleto pronat']]) ?>
        <?php endif; ?>
    </div>
</div>
