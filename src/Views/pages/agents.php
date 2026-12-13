<?php /** @var array $agents */ ?>
<div class="container page">
    <div class="page-head">
        <h1>Our agents</h1>
        <p class="muted">Each agent covers a few neighbourhoods and handles the whole process, from the first viewing to the notary.</p>
    </div>
    <div class="agent-grid">
        <?php foreach ($agents as $agent): ?>
            <article class="agent-tile">
                <span class="avatar avatar-lg" aria-hidden="true"><?= e(mb_substr($agent['name'], 0, 1) . mb_substr(strrchr($agent['name'], ' ') ?: '', 1, 1)) ?></span>
                <h2><?= e($agent['name']) ?></h2>
                <?php if ($agent['agency']): ?><p class="muted"><?= e($agent['agency']) ?></p><?php endif; ?>
                <?php if ($agent['bio']): ?><p><?= e($agent['bio']) ?></p><?php endif; ?>
                <ul class="agent-contact">
                    <?php if ($agent['phone']): ?><li><?= icon('phone') ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $agent['phone'])) ?>"><?= e($agent['phone']) ?></a></li><?php endif; ?>
                    <li><?= icon('mail') ?><a href="mailto:<?= e($agent['email']) ?>"><?= e($agent['email']) ?></a></li>
                </ul>
                <a class="link-arrow" href="<?= e(url('/listings?agent=' . (int) $agent['id'])) ?>"><?= plural((int) $agent['active_listings'], 'listing', 'listings') ?><?= icon('arrow-right') ?></a>
            </article>
        <?php endforeach; ?>
    </div>
</div>
