<?php /** @var int $status @var string $title */ ?>
<div class="container page error-page">
    <p class="error-code"><?= (int) $status ?></p>
    <h1><?= e($title) ?></h1>
    <p class="lead"><?= $status === 404
        ? 'This page doesn\'t exist, or the property has been sold and taken off the market.'
        : 'We couldn\'t finish that request. Please try again in a moment.' ?></p>
    <div class="error-actions">
        <a class="btn btn-primary" href="<?= e(url('/listings')) ?>">Browse properties</a>
        <a class="btn btn-ghost" href="<?= e(url('/')) ?>">Home page</a>
    </div>
</div>
