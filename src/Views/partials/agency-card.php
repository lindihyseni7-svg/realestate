<?php /** @var array $agency */ ?>
<a class="agency-card" href="<?= e(url('/agencies/' . $agency['slug'])) ?>">
    <img src="<?= e(upload_url($agency['image'])) ?>" alt="" loading="lazy" width="480" height="300">
    <span class="agency-card-body">
        <strong><?= e($agency['name']) ?><?php if ((int) $agency['is_verified'] === 1): ?><span class="verified-mark" title="Agjenci e verifikuar"><?= icon('badge-check') ?></span><?php endif; ?></strong>
        <span class="muted"><?= icon('map-pin') ?><?= e($agency['location_name'] ?? '') ?></span>
        <span class="agency-meta"><?= (int) $agency['listing_count'] ?> prona aktive · <?= (int) $agency['agent_count'] ?> agjentë</span>
    </span>
</a>
