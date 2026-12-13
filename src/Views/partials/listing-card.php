<?php
/** @var array $listing */
$favorites ??= [];
$reduced ??= [];
$saved = in_array((int) $listing['id'], $favorites, true);
$href = listing_url($listing);
?>
<article class="card">
    <div class="card-media-wrap">
        <a class="card-media" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e(upload_url($listing['cover'])) ?>" alt="" loading="lazy" decoding="async" width="640" height="440">
        </a>
        <div class="card-tags">
            <span class="card-tag"><?= e(purpose_label($listing['purpose'])) ?></span>
            <?php if ((int) $listing['is_verified'] === 1): ?><span class="card-tag card-tag-verified"><?= icon('badge-check') ?>E verifikuar</span><?php endif; ?>
            <?php if ($listing['status'] === 'reserved'): ?><span class="card-tag card-tag-warn">E rezervuar</span><?php endif; ?>
            <?php if (in_array((int) $listing['id'], $reduced, true)): ?><span class="card-tag card-tag-deal"><?= icon('trending-down') ?>Çmim i ulur</span><?php endif; ?>
        </div>
        <div class="card-actions">
            <button class="card-btn" type="button" data-compare="<?= (int) $listing['id'] ?>" aria-pressed="false" title="Shto te krahasimi"><?= icon('git-compare-arrows') ?><span class="sr-only">Krahaso</span></button>
            <button class="card-btn" type="button" data-save="<?= (int) $listing['id'] ?>" aria-pressed="<?= $saved ? 'true' : 'false' ?>" title="Ruaj"><?= icon('heart') ?><span class="sr-only">Ruaj pronën</span></button>
        </div>
        <?php if ((int) $listing['photo_count'] > 1): ?><span class="card-count"><?= icon('image') ?><?= (int) $listing['photo_count'] ?></span><?php endif; ?>
    </div>
    <div class="card-body">
        <p class="card-price"><?= e(money($listing['price'], $listing['purpose'])) ?>
            <?php if ($listing['purpose'] === 'sale' && $listing['area_m2'] && (int) $listing['has_rooms'] === 1): ?><span class="card-ppm"><?= number((float) $listing['price'] / (int) $listing['area_m2']) ?> €/m²</span><?php endif; ?>
        </p>
        <h3 class="card-title"><a href="<?= e($href) ?>"><?= e($listing['title']) ?></a></h3>
        <p class="card-place"><?= icon('map-pin') ?><?= e($listing['location_name'] ?? '') ?><?= $listing['address'] && !str_contains($listing['address'], (string) $listing['location_name']) ? ' · ' . e($listing['address']) : '' ?></p>
        <ul class="facts">
            <li><?= e($listing['type_name']) ?></li>
            <?php if ((int) $listing['has_rooms'] === 1 && $listing['bedrooms'] !== null): ?><li><?= icon('bed-double') ?><?= (int) $listing['bedrooms'] === 0 ? 'Garsonierë' : (int) $listing['bedrooms'] . ' dhoma' ?></li><?php endif; ?>
            <?php if ((int) $listing['has_rooms'] === 1 && $listing['bathrooms']): ?><li><?= icon('bath') ?><?= (int) $listing['bathrooms'] ?></li><?php endif; ?>
            <?php if ($listing['area_m2']): ?><li><?= icon('ruler') ?><?= number($listing['area_m2']) ?> m²</li><?php endif; ?>
        </ul>
    </div>
</article>
