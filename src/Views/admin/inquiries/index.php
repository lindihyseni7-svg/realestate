<?php
/** @var array $inquiries @var RealEstate\Core\Paginator $pager @var ?string $status @var string $q @var array $counts */
use RealEstate\Repositories\InquiryRepository;
?>
<div class="toolbar">
    <nav class="tabs" aria-label="Filter by status">
        <a href="<?= e(url('/admin/inquiries')) ?>"<?= $status === null ? ' aria-current="page"' : '' ?>>All <span><?= array_sum($counts) ?></span></a>
        <?php foreach (InquiryRepository::STATUSES as $key => $label): ?>
            <a href="<?= e(url('/admin/inquiries?status=' . $key)) ?>"<?= $status === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?> <span><?= $counts[$key] ?></span></a>
        <?php endforeach; ?>
    </nav>
    <form class="toolbar-search" method="get">
        <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name or email" aria-label="Search inquiries">
    </form>
</div>

<div class="panel panel-flush">
    <?php if ($inquiries): ?>
        <table class="table">
            <thead><tr><th>From</th><th>About</th><th>Viewing</th><th>Status</th><th>Received</th></tr></thead>
            <tbody>
            <?php foreach ($inquiries as $row): ?>
                <tr class="<?= $row['status'] === 'new' ? 'is-new' : '' ?>">
                    <td>
                        <a href="<?= e(url('/admin/inquiries/' . (int) $row['id'])) ?>"><strong><?= e(trim($row['first_name'] . ' ' . $row['last_name'])) ?></strong></a>
                        <span class="muted block"><?= e($row['email']) ?></span>
                    </td>
                    <td><?= e($row['listing_title'] ?? ($row['department'] ?: 'General question')) ?></td>
                    <td><?= $row['preferred_date'] ? e(date('D j M', strtotime($row['preferred_date']))) : '<span class="muted">–</span>' ?></td>
                    <td><span class="status status-<?= e($row['status']) ?>"><?= e(InquiryRepository::STATUSES[$row['status']]) ?></span></td>
                    <td class="muted"><?= e(date('j M Y, H:i', strtotime((string) $row['created_at']))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="empty">No inquiries here.</p>
    <?php endif; ?>
</div>
<div class="list-footer">
    <span class="muted"><?= $pager->total ? $pager->from() . '–' . $pager->to() . ' of ' . $pager->total : '' ?></span>
    <?php partial('pagination', ['pager' => $pager]); ?>
</div>
