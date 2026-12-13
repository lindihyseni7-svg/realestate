<?php
/** @var array $listings @var RealEstate\Core\Paginator $pager @var array $filters */
use RealEstate\Repositories\ListingRepository;
$canEdit = is_admin();
?>
<div class="toolbar">
    <form class="toolbar-search" method="get">
        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search title or address" aria-label="Search listings">
        <select name="status" aria-label="Status" data-autosubmit>
            <option value="">All statuses</option>
            <?php foreach (ListingRepository::STATUSES as $key => $label): ?>
                <option value="<?= $key ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-ghost" type="submit">Filter</button>
    </form>
    <a class="btn btn-primary" href="<?= e(url('/admin/listings/new')) ?>"><?= icon('plus') ?>New listing</a>
</div>

<div class="panel panel-flush">
    <?php if ($listings): ?>
    <table class="table table-listings">
        <thead><tr><th>Property</th><th>Price</th><th>Agent</th><th>Status</th><th class="num">Views</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($listings as $l): ?>
            <tr>
                <td>
                    <div class="row-media">
                        <img src="<?= e(upload_url($l['cover'])) ?>" alt="" width="64" height="44" loading="lazy">
                        <div>
                            <a href="<?= e(url('/admin/listings/' . (int) $l['id'])) ?>"><strong><?= e($l['title']) ?></strong></a>
                            <span class="muted"><?= e($l['type_name']) ?> · <?= e($l['location_name'] ?? $l['address']) ?><?= (int) $l['is_featured'] ? ' · Featured' : '' ?></span>
                        </div>
                    </div>
                </td>
                <td><?= e(money($l['price'], $l['purpose'])) ?></td>
                <td><?= e($l['agent_name']) ?></td>
                <td>
                    <form method="post" action="<?= e(url('/admin/listings/' . (int) $l['id'] . '/status')) ?>">
                        <?= csrf_field() ?>
                        <select name="status" class="status-select status-<?= e($l['status']) ?>" data-autosubmit aria-label="Status"<?= $canEdit ? '' : ' disabled' ?>>
                            <?php foreach (ListingRepository::STATUSES as $key => $label): ?>
                                <option value="<?= $key ?>"<?= $l['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </td>
                <td class="num"><?= (int) $l['views'] ?></td>
                <td class="row-actions">
                    <?php if ($l['status'] !== 'sold'): ?>
                        <a class="icon-btn" href="<?= e(url('/listings/' . $l['slug'])) ?>" target="_blank" rel="noopener" title="Open on website"><?= icon('external-link') ?></a>
                    <?php endif; ?>
                    <a class="icon-btn" href="<?= e(url('/admin/listings/' . (int) $l['id'])) ?>" title="Edit"><?= icon('pencil') ?></a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p class="empty">No listings match.</p>
    <?php endif; ?>
</div>
<div class="list-footer">
    <span class="muted"><?= $pager->total ? $pager->from() . '–' . $pager->to() . ' of ' . $pager->total : '' ?></span>
    <?php partial('pagination', ['pager' => $pager]); ?>
</div>
