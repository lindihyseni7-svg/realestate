<?php /** @var array $agent */ ?>
<article class="agent-tile">
    <a href="<?= e(url('/agents/' . $agent['slug'])) ?>" class="agent-tile-photo"><?= avatar($agent['name'], $agent['photo'], 'avatar avatar-xl') ?></a>
    <h3><a href="<?= e(url('/agents/' . $agent['slug'])) ?>"><?= e($agent['name']) ?></a></h3>
    <p class="muted"><?= e($agent['title'] ?? 'Agjent') ?><?php if (!empty($agent['agency_name'])): ?> · <a href="<?= e(url('/agencies/' . $agent['agency_slug'])) ?>"><?= e($agent['agency_name']) ?></a><?php endif; ?></p>
    <ul class="agent-contact">
        <?php if ($agent['phone']): ?><li><?= icon('phone') ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $agent['phone'])) ?>"><?= e($agent['phone']) ?></a></li><?php endif; ?>
        <li><?= icon('mail') ?><a href="mailto:<?= e($agent['email']) ?>"><?= e($agent['email']) ?></a></li>
    </ul>
    <a class="link-arrow" href="<?= e(url('/agents/' . $agent['slug'])) ?>"><?= (int) $agent['active_listings'] ?> prona<?= icon('arrow-right') ?></a>
</article>
