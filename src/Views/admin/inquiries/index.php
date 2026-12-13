<?php
/** @var array $inquiries @var RealEstate\Core\Paginator $pager @var ?string $status @var string $q @var array $counts */
use RealEstate\Repositories\InquiryRepository;
?>
<div class="toolbar">
    <nav class="tabs" aria-label="Statusi">
        <a href="<?= e(url('/admin/inquiries')) ?>"<?= $status === null ? ' aria-current="page"' : '' ?>>Të gjitha <span class="tab-count"><?= array_sum($counts) ?></span></a>
        <?php foreach (InquiryRepository::STATUSES as $key => $label): ?>
            <a href="<?= e(url('/admin/inquiries?status=' . $key)) ?>"<?= $status === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?> <span class="tab-count"><?= $counts[$key] ?></span></a>
        <?php endforeach; ?>
    </nav>
    <form class="toolbar-search" method="get">
        <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Emri ose email-i" aria-label="Kërko kërkesat">
    </form>
</div>

<div class="panel panel-flush">
    <?php if ($inquiries): ?>
        <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Nga</th><th>Për</th><th>Vizita</th><th>Statusi</th><th>Marrë</th></tr></thead>
            <tbody>
            <?php foreach ($inquiries as $row): ?>
                <tr class="<?= $row['status'] === 'new' ? 'is-new' : '' ?>">
                    <td>
                        <a href="<?= e(url('/admin/inquiries/' . (int) $row['id'])) ?>"><strong><?= e(trim($row['first_name'] . ' ' . $row['last_name'])) ?></strong></a>
                        <span class="muted block"><?= e($row['email']) ?></span>
                    </td>
                    <td><?= e($row['listing_title'] ?? ($row['agency_name'] ? 'Agjencia ' . $row['agency_name'] : ($row['department'] ?: 'Pyetje e përgjithshme'))) ?></td>
                    <td><?= $row['preferred_date'] ? e(date_sq($row['preferred_date'])) : '<span class="muted">–</span>' ?></td>
                    <td><span class="status status-<?= e($row['status']) ?>"><?= e(InquiryRepository::STATUSES[$row['status']]) ?></span></td>
                    <td class="muted"><?= e(date_sq($row['created_at'], true)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php else: ?>
        <?php partial('empty', ['icon' => 'inbox', 'title' => 'Asnjë kërkesë këtu', 'text' => 'Kërkesat vijnë nga faqja e kontaktit, faqet e pronave dhe të agjencive.']) ?>
    <?php endif; ?>
</div>
<div class="list-footer">
    <span class="muted"><?= $pager->total ? $pager->from() . '–' . $pager->to() . ' nga ' . $pager->total : '' ?></span>
    <?php partial('pagination', ['pager' => $pager]); ?>
</div>
