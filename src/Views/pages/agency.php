<?php /** @var array $agency @var array $agents @var array $listings @var array $favorites */ $errors = errors(); ?>
<section class="agency-hero" style="--bg: url('<?= e(upload_url($agency['image'])) ?>')">
    <div class="container agency-hero-inner">
        <nav class="breadcrumbs breadcrumbs-light" aria-label="Rruga"><a href="<?= e(url('/agencies')) ?>">Agjencitë</a><span>/</span><span><?= e($agency['name']) ?></span></nav>
        <h1><?= e($agency['name']) ?><?php if ((int) $agency['is_verified'] === 1): ?><span class="pill pill-verified"><?= icon('badge-check') ?>E verifikuar</span><?php endif; ?></h1>
        <p><?= icon('map-pin') ?><?= e($agency['address']) ?></p>
    </div>
</section>
<div class="container page">
    <div class="listing-layout">
        <div>
            <section class="block">
                <h2>Rreth agjencisë</h2>
                <p class="lead"><?= e($agency['description']) ?></p>
                <ul class="stat-row">
                    <li><strong><?= (int) $agency['listing_count'] ?></strong><span>prona aktive</span></li>
                    <li><strong><?= (int) $agency['agent_count'] ?></strong><span>agjentë</span></li>
                    <?php if ($agency['founded_year']): ?><li><strong><?= (int) $agency['founded_year'] ?></strong><span>viti i themelimit</span></li><?php endif; ?>
                </ul>
            </section>
            <section class="block">
                <h2>Ekipi</h2>
                <div class="agent-grid agent-grid-sm">
                    <?php foreach ($agents as $agent): ?>
                        <?php partial('agent-card', ['agent' => $agent + ['agency_name' => null]]) ?>
                    <?php endforeach; ?>
                </div>
            </section>
            <section class="block">
                <h2>Pronat e agjencisë</h2>
                <?php if ($listings): ?>
                    <?php partial('listing-grid', ['listings' => $listings, 'favorites' => $favorites, 'columns' => 2]) ?>
                <?php else: ?>
                    <p class="muted">Agjencia nuk ka prona aktive tani.</p>
                <?php endif; ?>
            </section>
        </div>
        <aside class="listing-aside" id="contact">
            <div class="contact-card">
                <p class="agent-label">Kontakti</p>
                <ul class="agent-contact">
                    <?php if ($agency['phone']): ?><li><?= icon('phone') ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $agency['phone'])) ?>"><?= e($agency['phone']) ?></a></li><?php endif; ?>
                    <?php if ($agency['email']): ?><li><?= icon('mail') ?><a href="mailto:<?= e($agency['email']) ?>"><?= e($agency['email']) ?></a></li><?php endif; ?>
                    <?php if ($agency['website']): ?><li><?= icon('globe') ?><span><?= e($agency['website']) ?></span></li><?php endif; ?>
                </ul>
                <form class="inquiry" method="post" action="<?= e(url('/agencies/' . $agency['slug'] . '/contact')) ?>" data-once>
                    <h2>Dërgo mesazh</h2>
                    <?= csrf_field() ?><?= honeypot_field() ?>
                    <?php $me = auth_user(); ?>
                    <label class="field"><span class="field-label">Emri</span><input name="name" value="<?= e(old('name', $me['name'] ?? '')) ?>" required><?= field_error('name') ?></label>
                    <label class="field"><span class="field-label">Email</span><input type="email" name="email" value="<?= e(old('email', $me['email'] ?? '')) ?>" required><?= field_error('email') ?></label>
                    <label class="field"><span class="field-label">Telefoni <em>(opsional)</em></span><input type="tel" name="phone" value="<?= e(old('phone')) ?>"><?= field_error('phone') ?></label>
                    <label class="field"><span class="field-label">Mesazhi</span><textarea name="message" rows="4" required><?= e(old('message')) ?></textarea><?= field_error('message') ?></label>
                    <button class="btn btn-primary btn-block" type="submit"><?= icon('send') ?>Dërgo</button>
                </form>
            </div>
        </aside>
    </div>
</div>
