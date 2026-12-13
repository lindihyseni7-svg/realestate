<?php /** @var int $status @var string $title */ ?>
<div class="container page error-page">
    <p class="error-code"><?= (int) $status ?></p>
    <h1><?= e($title) ?></h1>
    <p class="lead"><?= match ($status) {
        404 => 'Kjo faqe nuk ekziston, ose prona është shitur dhe është hequr nga platforma.',
        403 => 'Nuk keni leje për ta hapur këtë faqe.',
        429 => 'Keni bërë shumë kërkesa në pak kohë. Prisni pak dhe provoni përsëri.',
        default => 'Kërkesa nuk u përfundua. Provoni përsëri pas pak.',
    } ?></p>
    <div class="error-actions">
        <a class="btn btn-primary" href="<?= e(url('/properties')) ?>">Shfleto pronat</a>
        <a class="btn btn-ghost" href="<?= e(url('/')) ?>">Ballina</a>
    </div>
</div>
