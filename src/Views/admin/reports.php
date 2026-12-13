<?php
/** @var array $reports @var string $status */
use RealEstate\Repositories\ReportRepository;
$canEdit = is_admin();
$disabled = $canEdit ? '' : ' disabled';
?>
<div class="toolbar">
    <nav class="tabs" aria-label="Statusi">
        <?php foreach (ReportRepository::STATUSES as $key => $label): ?>
            <a href="<?= e(url('/admin/reports?status=' . $key)) ?>"<?= $status === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
        <a href="<?= e(url('/admin/reports?status=all')) ?>"<?= !isset(ReportRepository::STATUSES[$status]) ? ' aria-current="page"' : '' ?>>Të gjitha</a>
    </nav>
</div>

<?php if ($reports): ?>
    <div class="report-list">
        <?php foreach ($reports as $r): $id = (int) $r['id']; ?>
            <article class="panel report-item">
                <div class="report-main">
                    <div class="report-head">
                        <span class="pill <?= $r['status'] === 'open' ? 'pill-danger' : 'pill-muted' ?>"><?= e(ReportRepository::STATUSES[$r['status']]) ?></span>
                        <strong><?= e(ReportRepository::REASONS[$r['reason']] ?? $r['reason']) ?></strong>
                        <span class="muted">· <?= e(time_ago($r['created_at'])) ?> · nga <?= e($r['reporter'] ?: 'vizitor anonim') ?></span>
                    </div>
                    <p class="report-listing"><?= icon('building-2') ?><a href="<?= e(url('/admin/listings/' . (int) $r['listing_id'])) ?>"><?= e($r['listing_title']) ?></a>
                        <?php if ($r['moderation'] === 'rejected'): ?><span class="pill pill-danger">E hequr nga faqja</span><?php endif; ?>
                    </p>
                    <?php if ($r['message']): ?><blockquote class="message"><?= nl2br(e($r['message'])) ?></blockquote><?php endif; ?>
                </div>
                <?php if ($r['status'] === 'open'): ?>
                    <div class="report-actions">
                        <?php if ($r['moderation'] === 'approved'): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/properties/' . $r['listing_slug'])) ?>" target="_blank" rel="noopener"><?= icon('external-link') ?>Shiko shpalljen</a><?php endif; ?>
                        <form method="post" action="<?= e(url('/admin/reports/' . $id . '/status')) ?>" data-confirm="Ta heqim shpalljen nga faqja? Pronari e sheh arsyen te paneli i tij.">
                            <?= csrf_field() ?><input type="hidden" name="status" value="resolved"><input type="hidden" name="hide" value="1">
                            <button class="btn btn-danger btn-sm" type="submit"<?= $disabled ?>><?= icon('eye-off') ?>Hiq shpalljen</button>
                        </form>
                        <form method="post" action="<?= e(url('/admin/reports/' . $id . '/status')) ?>">
                            <?= csrf_field() ?><input type="hidden" name="status" value="resolved">
                            <button class="btn btn-ghost btn-sm" type="submit"<?= $disabled ?>><?= icon('check') ?>U zgjidh</button>
                        </form>
                        <form method="post" action="<?= e(url('/admin/reports/' . $id . '/status')) ?>">
                            <?= csrf_field() ?><input type="hidden" name="status" value="dismissed">
                            <button class="btn btn-ghost btn-sm" type="submit"<?= $disabled ?>><?= icon('x') ?>Hidhe poshtë</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="report-actions">
                        <span class="muted small"><?= $r['resolved_at'] ? 'Mbyllur ' . e(date_sq($r['resolved_at'], true)) : '' ?></span>
                        <form method="post" action="<?= e(url('/admin/reports/' . $id . '/status')) ?>">
                            <?= csrf_field() ?><input type="hidden" name="status" value="open">
                            <button class="link-btn" type="submit"<?= $disabled ?>>Rihape</button>
                        </form>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="panel"><?php partial('empty', ['icon' => 'shield-check', 'title' => 'Asnjë raportim këtu', 'text' => 'Vizitorët mund të raportojnë një shpallje nga faqja e saj.']) ?></div>
<?php endif; ?>
