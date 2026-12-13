<?php /** @var array $listings */ ?>
<div class="grid-cards<?= isset($columns) ? ' grid-cards-' . (int) $columns : '' ?>">
    <?php foreach ($listings as $listing): ?>
        <?php partial('listing-card', ['listing' => $listing, 'favorites' => $favorites ?? [], 'reduced' => $reduced ?? []]) ?>
    <?php endforeach; ?>
</div>
