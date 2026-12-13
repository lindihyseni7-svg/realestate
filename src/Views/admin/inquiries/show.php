<?php
/** @var array $inquiry */
use RealEstate\Repositories\InquiryRepository;
$name = trim($inquiry['first_name'] . ' ' . $inquiry['last_name']);
$subject = 'Re: ' . ($inquiry['listing_title'] ?? 'mesazhi juaj te ' . site_name());
$disabled = is_admin() ? '' : ' disabled';
?>
<div class="form-head">
    <a class="back-link" href="<?= e(url('/admin/inquiries')) ?>"><?= icon('arrow-left') ?>Të gjitha kërkesat</a>
</div>

<div class="form-grid">
    <div class="form-main">
        <section class="panel">
            <div class="panel-head">
                <div class="row-person"><?= avatar($name) ?><h2><?= e($name) ?></h2></div>
                <span class="status status-<?= e($inquiry['status']) ?>"><?= e(InquiryRepository::STATUSES[$inquiry['status']]) ?></span>
            </div>
            <p class="muted">Marrë <?= e(date_sq($inquiry['created_at'], true)) ?></p>
            <blockquote class="message"><?= nl2br(e($inquiry['message'])) ?></blockquote>
            <div class="btn-row">
                <a class="btn btn-primary" href="mailto:<?= e($inquiry['email']) ?>?subject=<?= rawurlencode($subject) ?>"><?= icon('mail') ?>Përgjigju me email</a>
                <?php if ($inquiry['phone']): ?>
                    <a class="btn btn-ghost" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $inquiry['phone'])) ?>"><?= icon('phone') ?>Telefono</a>
                <?php endif; ?>
            </div>
        </section>
    </div>
    <aside class="form-side">
        <section class="panel">
            <h2>Detajet</h2>
            <dl class="detail-list">
                <div><dt>Email</dt><dd><?= e($inquiry['email']) ?></dd></div>
                <div><dt>Telefoni</dt><dd><?= e($inquiry['phone'] ?: '–') ?></dd></div>
                <div><dt>Tema</dt><dd><?= e($inquiry['department'] ?: '–') ?></dd></div>
                <div><dt>Data e vizitës</dt><dd><?= $inquiry['preferred_date'] ? e(date_sq($inquiry['preferred_date'])) : '–' ?></dd></div>
                <?php if ($inquiry['agency_name']): ?><div><dt>Agjencia</dt><dd><?= e($inquiry['agency_name']) ?></dd></div><?php endif; ?>
                <?php if ($inquiry['listing_title']): ?>
                    <div><dt>Prona</dt><dd><a href="<?= e(url('/properties/' . $inquiry['listing_slug'])) ?>" target="_blank" rel="noopener"><?= e($inquiry['listing_title']) ?></a><br><span class="muted"><?= e(money($inquiry['listing_price'], $inquiry['listing_purpose'])) ?></span></dd></div>
                    <?php if ($inquiry['agent_name']): ?><div><dt>Agjenti</dt><dd><?= e($inquiry['agent_name']) ?></dd></div><?php endif; ?>
                <?php endif; ?>
            </dl>
        </section>
        <section class="panel">
            <h2>Ndrysho statusin</h2>
            <form method="post" action="<?= e(url('/admin/inquiries/' . (int) $inquiry['id'] . '/status')) ?>" class="status-buttons">
                <?= csrf_field() ?>
                <?php foreach (InquiryRepository::STATUSES as $key => $label): ?>
                    <button class="btn btn-sm<?= $inquiry['status'] === $key ? ' is-active' : '' ?>" name="status" value="<?= $key ?>" type="submit"<?= $disabled ?>><?= e($label) ?></button>
                <?php endforeach; ?>
            </form>
            <form method="post" action="<?= e(url('/admin/inquiries/' . (int) $inquiry['id'] . '/delete')) ?>" data-confirm="Ta fshijmë këtë kërkesë?" class="mt">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-danger" type="submit"<?= $disabled ?>><?= icon('trash-2') ?>Fshi</button>
            </form>
        </section>
    </aside>
</div>
