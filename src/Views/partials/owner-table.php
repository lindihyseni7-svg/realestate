<?php
/** Owner's listing table with interest figures and quick status change. @var array $listings */
use RealEstate\Repositories\ListingRepository;
?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Prona</th><th>Statusi</th><th class="num">Shikime</th><th class="num">Ruajtje</th><th class="num">Biseda</th><th><span class="sr-only">Veprime</span></th></tr></thead>
    <tbody>
        <?php foreach ($listings as $l): ?>
            <tr>
                <td>
                    <div class="row-media">
                        <img src="<?= e(upload_url($l['cover'])) ?>" alt="" loading="lazy">
                        <div><a href="<?= e(url('/account/listings/' . (int) $l['id'])) ?>"><strong><?= e($l['title']) ?></strong></a><span class="muted"><?= e(money($l['price'], $l['purpose'])) ?> · <?= e($l['location_name']) ?></span></div>
                    </div>
                </td>
                <td>
                    <?php if ($l['moderation'] === 'approved'): ?>
                        <form method="post" action="<?= e(url('/account/listings/' . (int) $l['id'] . '/status')) ?>">
                            <?= csrf_field() ?>
                            <select name="status" class="status-select status-<?= e($l['status']) ?>" data-autosubmit aria-label="Statusi">
                                <?php foreach (ListingRepository::STATUSES as $key => $label): ?><option value="<?= $key ?>"<?= $l['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                            </select>
                        </form>
                    <?php else: ?>
                        <?php partial('moderation-pill', ['listing' => $l]) ?>
                    <?php endif; ?>
                </td>
                <td class="num"><?= number($l['views']) ?></td>
                <td class="num"><?= (int) $l['favorite_count'] ?></td>
                <td class="num"><?= (int) $l['conversation_count'] ?></td>
                <td class="row-actions">
                    <a class="icon-btn" href="<?= e(listing_url($l)) ?>" title="Shiko"><?= icon('eye') ?><span class="sr-only">Shiko</span></a>
                    <a class="icon-btn" href="<?= e(url('/account/listings/' . (int) $l['id'])) ?>" title="Ndrysho"><?= icon('pencil') ?><span class="sr-only">Ndrysho</span></a>
                    <form method="post" action="<?= e(url('/account/listings/' . (int) $l['id'] . '/delete')) ?>" data-confirm="Ta fshijmë “<?= e($l['title']) ?>”?">
                        <?= csrf_field() ?><button class="icon-btn icon-btn-danger" type="submit" title="Fshi"><?= icon('trash-2') ?><span class="sr-only">Fshi</span></button>
                    </form>
                </td>
            </tr>
            <?php if ($l['moderation'] === 'rejected' && $l['moderation_note']): ?>
                <tr class="row-note"><td colspan="6"><?= icon('circle-alert') ?>Arsyeja e refuzimit: <?= e($l['moderation_note']) ?></td></tr>
            <?php endif; ?>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
