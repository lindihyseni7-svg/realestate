<?php
/** @var array $listing */
[$class, $label] = match (true) {
    $listing['moderation'] === 'pending' => ['pill-warn', 'Në pritje të aprovimit'],
    $listing['moderation'] === 'rejected' => ['pill-danger', 'E refuzuar'],
    $listing['status'] === 'sold' => ['pill-muted', 'E shitur / dhënë'],
    $listing['status'] === 'reserved' => ['pill-warn', 'E rezervuar'],
    default => ['pill', 'Publike'],
};
?>
<span class="pill <?= $class ?>"><?= e($label) ?></span>
