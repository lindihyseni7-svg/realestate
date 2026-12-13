<?php
/** @var array $stats @var array $inquiryCounts @var array $latestInquiries @var array $perDay @var array $mostViewed */
use RealEstate\Repositories\InquiryRepository;
$maxDay = max(1, max($perDay));
$newCount = $inquiryCounts['new'];
?>
<div class="kpis">
    <div class="kpi">
        <span class="kpi-label">Active listings</span>
        <strong><?= (int) $stats['available'] ?></strong>
        <span class="kpi-note"><?= (int) $stats['reserved'] ?> reserved · <?= (int) $stats['sold'] ?> sold or let</span>
    </div>
    <div class="kpi">
        <span class="kpi-label">New inquiries</span>
        <strong><?= $newCount ?></strong>
        <span class="kpi-note"><a href="<?= e(url('/admin/inquiries?status=new')) ?>">Open inbox</a></span>
    </div>
    <div class="kpi">
        <span class="kpi-label">Viewings booked</span>
        <strong><?= $inquiryCounts['viewing'] ?></strong>
        <span class="kpi-note"><?= array_sum($inquiryCounts) ?> inquiries in total</span>
    </div>
    <div class="kpi">
        <span class="kpi-label">Average asking price</span>
        <strong><?= e(money($stats['avg_sale_price'])) ?></strong>
        <span class="kpi-note">Properties for sale</span>
    </div>
</div>

<div class="dash-grid">
    <section class="panel">
        <div class="panel-head">
            <h2>Inquiries, last 14 days</h2>
            <span class="muted"><?= array_sum($perDay) ?> total</span>
        </div>
        <div class="bars" role="img" aria-label="Inquiries per day for the last 14 days">
            <?php foreach ($perDay as $day => $count): ?>
                <div class="bar" title="<?= e(date('j M', strtotime($day))) ?>: <?= $count ?>">
                    <span style="height: <?= round($count / $maxDay * 100) ?>%"></span>
                    <small><?= e(date('j', strtotime($day))) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Most viewed</h2></div>
        <ol class="rank">
            <?php foreach ($mostViewed as $item): ?>
                <li>
                    <a href="<?= e(url('/admin/listings/' . (int) $item['id'])) ?>"><?= e($item['title']) ?></a>
                    <span class="muted"><?= icon('eye') ?><?= (int) $item['views'] ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>
</div>

<section class="panel">
    <div class="panel-head">
        <h2>Latest inquiries</h2>
        <a href="<?= e(url('/admin/inquiries')) ?>">All inquiries</a>
    </div>
    <?php if ($latestInquiries): ?>
        <table class="table">
            <thead><tr><th>From</th><th>About</th><th>Status</th><th>Received</th></tr></thead>
            <tbody>
            <?php foreach ($latestInquiries as $row): ?>
                <tr>
                    <td><a href="<?= e(url('/admin/inquiries/' . (int) $row['id'])) ?>"><?= e(trim($row['first_name'] . ' ' . $row['last_name'])) ?></a></td>
                    <td><?= e($row['listing_title'] ?? 'General question') ?></td>
                    <td><span class="status status-<?= e($row['status']) ?>"><?= e(InquiryRepository::STATUSES[$row['status']]) ?></span></td>
                    <td class="muted"><?= e(date('j M, H:i', strtotime((string) $row['created_at']))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="empty">No inquiries yet.</p>
    <?php endif; ?>
</section>
