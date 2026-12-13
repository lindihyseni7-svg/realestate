<?php /** @var array $listing */ ?>
<article class="card">
    <a class="card-media" href="<?= e(url('/listings/' . $listing['slug'])) ?>">
        <img src="<?= e(upload_url($listing['cover'])) ?>" alt="" loading="lazy" decoding="async" width="640" height="440">
        <span class="card-tag"><?= $listing['purpose'] === 'rent' ? 'For rent' : 'For sale' ?></span>
        <?php if ($listing['status'] === 'reserved'): ?><span class="card-tag card-tag-warn">Reserved</span><?php endif; ?>
        <?php if ((int) $listing['photo_count'] > 1): ?><span class="card-count"><?= icon('image') ?><?= (int) $listing['photo_count'] ?></span><?php endif; ?>
    </a>
    <div class="card-body">
        <p class="card-price"><?= e(money($listing['price'], $listing['purpose'])) ?></p>
        <h3 class="card-title"><a href="<?= e(url('/listings/' . $listing['slug'])) ?>"><?= e($listing['title']) ?></a></h3>
        <p class="card-place"><?= icon('map-pin') ?><?= e($listing['address']) ?></p>
        <ul class="facts">
            <li><?= e($listing['type_name']) ?></li>
            <?php if ((int) $listing['bedrooms'] > 0): ?><li><?= icon('bed-double') ?><?= (int) $listing['bedrooms'] ?> bd</li><?php endif; ?>
            <?php if ($listing['bathrooms'] !== null): ?><li><?= icon('bath') ?><?= (int) $listing['bathrooms'] ?> ba</li><?php endif; ?>
            <?php if ($listing['area_m2']): ?><li><?= icon('ruler') ?><?= (int) $listing['area_m2'] ?> m²</li><?php endif; ?>
        </ul>
    </div>
</article>
