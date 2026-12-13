<?php
/** @var array $totals @var array $views @var array $pending @var array $reports @var array $latestInquiries @var array $topListings */
use RealEstate\Repositories\InquiryRepository;
use RealEstate\Repositories\ReportRepository;
?>
<div class="kpis">
    <a class="kpi" href="<?= e(url('/admin/listings')) ?>"><span class="kpi-label">Prona publike</span><strong><?= number($totals['live_listings']) ?></strong><span class="kpi-note"><?= (int) $totals['verified_listings'] ?> të verifikuara</span></a>
    <a class="kpi<?= $totals['pending_listings'] ? ' kpi-alert' : '' ?>" href="<?= e(url('/admin/listings?moderation=pending')) ?>"><span class="kpi-label">Në pritje të aprovimit</span><strong><?= (int) $totals['pending_listings'] ?></strong><span class="kpi-note">shpallje nga përdoruesit</span></a>
    <a class="kpi" href="<?= e(url('/admin/users')) ?>"><span class="kpi-label">Përdorues</span><strong><?= number($totals['users']) ?></strong><span class="kpi-note">+<?= (int) $totals['new_users'] ?> në 30 ditë</span></a>
    <a class="kpi" href="<?= e(url('/admin/analytics')) ?>"><span class="kpi-label">Shikime, 30 ditë</span><strong><?= number($totals['views_30']) ?></strong><span class="kpi-note"><?= number($totals['messages_30']) ?> mesazhe mes përdoruesve</span></a>
</div>

<div class="dash-grid">
    <section class="panel">
        <div class="panel-head"><h2>Shikimet e pronave, 14 ditët e fundit</h2><a href="<?= e(url('/admin/analytics')) ?>">Analitika</a></div>
        <?php partial('bar-chart', ['series' => $views, 'label' => 'Shikime për ditë']) ?>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Kërkon vëmendje</h2></div>
        <ul class="todo-list">
            <li><a href="<?= e(url('/admin/listings?moderation=pending')) ?>"><?= icon('clock') ?><span>Prona për aprovim</span><strong><?= (int) $totals['pending_listings'] ?></strong></a></li>
            <li><a href="<?= e(url('/admin/reports')) ?>"><?= icon('flag') ?><span>Raportime të hapura</span><strong><?= (int) $totals['open_reports'] ?></strong></a></li>
            <li><a href="<?= e(url('/admin/inquiries?status=new')) ?>"><?= icon('inbox') ?><span>Kërkesa të reja</span><strong><?= (int) $totals['new_inquiries'] ?></strong></a></li>
            <li><a href="<?= e(url('/admin/agencies')) ?>"><?= icon('building') ?><span>Agjenci / agjentë</span><strong><?= (int) $totals['agencies'] ?> / <?= (int) $totals['agents'] ?></strong></a></li>
        </ul>
    </section>
</div>

<section class="panel panel-flush">
    <div class="panel-head panel-head-pad"><h2>Radha e aprovimit</h2><a href="<?= e(url('/admin/listings?moderation=pending')) ?>">Të gjitha</a></div>
    <?php if ($pending): ?>
        <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Prona</th><th>Publikuar nga</th><th>Dërguar</th><th><span class="sr-only">Veprime</span></th></tr></thead>
            <tbody>
            <?php foreach ($pending as $l): ?>
                <tr>
                    <td><div class="row-media"><img src="<?= e(upload_url($l['cover'])) ?>" alt="" loading="lazy"><div><a href="<?= e(url('/admin/listings/' . (int) $l['id'])) ?>"><strong><?= e($l['title']) ?></strong></a><span class="muted"><?= e(money($l['price'], $l['purpose'])) ?> · <?= e($l['location_name']) ?> · <?= (int) $l['photo_count'] ?> foto</span></div></div></td>
                    <td><?= e($l['owner_name'] ?? $l['agent_name'] ?? '–') ?></td>
                    <td class="muted"><?= e(time_ago($l['created_at'])) ?></td>
                    <td class="row-actions">
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/listings/' . (int) $l['id'])) ?>">Shqyrto</a>
                        <form method="post" action="<?= e(url('/admin/listings/' . (int) $l['id'] . '/moderate')) ?>">
                            <?= csrf_field() ?><input type="hidden" name="decision" value="approved">
                            <button class="btn btn-primary btn-sm" type="submit"<?= is_admin() ? '' : ' disabled' ?>><?= icon('check') ?>Aprovo</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php else: ?>
        <p class="empty-inline muted">Asnjë pronë në pritje. Çdo shpallje e re e përdoruesve shfaqet këtu.</p>
    <?php endif; ?>
</section>

<div class="dash-grid dash-grid-even">
    <section class="panel">
        <div class="panel-head"><h2>Raportimet e hapura</h2><a href="<?= e(url('/admin/reports')) ?>">Të gjitha</a></div>
        <?php if ($reports): ?>
            <ul class="mini-list">
                <?php foreach ($reports as $r): ?>
                    <li><a class="mini-row" href="<?= e(url('/admin/reports')) ?>"><span class="mini-icon mini-icon-danger"><?= icon('flag') ?></span><span><strong><?= e($r['listing_title']) ?></strong><span class="muted"><?= e(ReportRepository::REASONS[$r['reason']] ?? $r['reason']) ?></span></span><small class="muted"><?= e(time_ago($r['created_at'])) ?></small></a></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted">Asnjë raportim i hapur.</p>
        <?php endif; ?>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Kërkesat e fundit</h2><a href="<?= e(url('/admin/inquiries')) ?>">Të gjitha</a></div>
        <?php if ($latestInquiries): ?>
            <ul class="mini-list">
                <?php foreach ($latestInquiries as $i): $name = trim($i['first_name'] . ' ' . $i['last_name']); ?>
                    <li><a class="mini-row<?= $i['status'] === 'new' ? ' is-unread' : '' ?>" href="<?= e(url('/admin/inquiries/' . (int) $i['id'])) ?>"><?= avatar($name) ?><span><strong><?= e($name) ?></strong><span class="muted"><?= e($i['listing_title'] ?? 'Pyetje e përgjithshme') ?></span></span><span class="status status-<?= e($i['status']) ?>"><?= e(InquiryRepository::STATUSES[$i['status']]) ?></span></a></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted">Ende pa kërkesa.</p>
        <?php endif; ?>
    </section>
</div>

<section class="panel panel-flush">
    <div class="panel-head panel-head-pad"><h2>Më të shikuarat këtë javë</h2></div>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Prona</th><th class="num">7 ditë</th><th class="num">Gjithsej</th><th class="num">Ruajtje</th><th class="num">Kontakte</th></tr></thead>
        <tbody>
        <?php foreach ($topListings as $l): ?>
            <tr>
                <td><a href="<?= e(url('/admin/listings/' . (int) $l['id'])) ?>"><strong><?= e($l['title']) ?></strong></a><span class="muted block"><?= e(money($l['price'], $l['purpose'])) ?></span></td>
                <td class="num"><?= number($l['views_7']) ?></td>
                <td class="num"><?= number($l['views']) ?></td>
                <td class="num"><?= (int) $l['favorites'] ?></td>
                <td class="num"><?= (int) $l['leads'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
