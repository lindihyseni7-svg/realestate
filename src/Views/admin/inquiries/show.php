<?php
/** @var array $inquiry */
use RealEstate\Repositories\InquiryRepository;
$name = trim($inquiry['first_name'] . ' ' . $inquiry['last_name']);
$subject = 'Re: ' . ($inquiry['listing_title'] ?? 'your message to Prona');
?>
<div class="form-head">
    <a class="back-link" href="<?= e(url('/admin/inquiries')) ?>"><?= icon('arrow-left') ?>All inquiries</a>
</div>

<div class="form-grid">
    <div class="form-main">
        <section class="panel">
            <div class="panel-head">
                <h2><?= e($name) ?></h2>
                <span class="status status-<?= e($inquiry['status']) ?>"><?= e(InquiryRepository::STATUSES[$inquiry['status']]) ?></span>
            </div>
            <p class="muted">Received <?= e(date('l j F Y, H:i', strtotime((string) $inquiry['created_at']))) ?></p>
            <blockquote class="message"><?= nl2br(e($inquiry['message'])) ?></blockquote>
            <div class="btn-row">
                <a class="btn btn-primary" href="mailto:<?= e($inquiry['email']) ?>?subject=<?= rawurlencode($subject) ?>"><?= icon('mail') ?>Reply by email</a>
                <?php if ($inquiry['phone']): ?>
                    <a class="btn btn-ghost" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $inquiry['phone'])) ?>"><?= icon('phone') ?>Call</a>
                <?php endif; ?>
            </div>
        </section>
    </div>
    <aside class="form-side">
        <section class="panel">
            <h2>Details</h2>
            <dl class="detail-list">
                <div><dt>Email</dt><dd><?= e($inquiry['email']) ?></dd></div>
                <div><dt>Phone</dt><dd><?= e($inquiry['phone'] ?: '–') ?></dd></div>
                <div><dt>Topic</dt><dd><?= e($inquiry['department'] ?: '–') ?></dd></div>
                <div><dt>Viewing date</dt><dd><?= $inquiry['preferred_date'] ? e(date('l j F Y', strtotime($inquiry['preferred_date']))) : '–' ?></dd></div>
                <?php if ($inquiry['listing_title']): ?>
                    <div><dt>Property</dt><dd><a href="<?= e(url('/listings/' . $inquiry['listing_slug'])) ?>" target="_blank" rel="noopener"><?= e($inquiry['listing_title']) ?></a><br><span class="muted"><?= e(money($inquiry['listing_price'], $inquiry['listing_purpose'])) ?></span></dd></div>
                    <div><dt>Agent</dt><dd><?= e($inquiry['agent_name']) ?></dd></div>
                <?php endif; ?>
            </dl>
        </section>
        <section class="panel">
            <h2>Update status</h2>
            <form method="post" action="<?= e(url('/admin/inquiries/' . (int) $inquiry['id'] . '/status')) ?>" class="status-buttons">
                <?= csrf_field() ?>
                <?php foreach (InquiryRepository::STATUSES as $key => $label): ?>
                    <button class="btn btn-small<?= $inquiry['status'] === $key ? ' is-active' : '' ?>" name="status" value="<?= $key ?>" type="submit"<?= is_admin() ? '' : ' disabled' ?>><?= e($label) ?></button>
                <?php endforeach; ?>
            </form>
            <form method="post" action="<?= e(url('/admin/inquiries/' . (int) $inquiry['id'] . '/delete')) ?>" data-confirm="Delete this inquiry?" class="mt">
                <?= csrf_field() ?>
                <button class="btn btn-small btn-danger" type="submit"<?= is_admin() ? '' : ' disabled' ?>><?= icon('trash-2') ?>Delete</button>
            </form>
        </section>
    </aside>
</div>
