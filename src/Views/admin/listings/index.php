<?php
/** @var array $listings @var RealEstate\Core\Paginator $pager @var array $filters @var array $stats @var array $locations */
use RealEstate\Repositories\ListingRepository;
$canEdit = is_admin();
$disabled = $canEdit ? '' : ' disabled';
$tab = static fn (string $moderation): string => url('/admin/listings' . ($moderation ? '?moderation=' . $moderation : ''));
?>
<div class="kpis kpis-sm">
    <div class="kpi"><span class="kpi-label">Gjithsej</span><strong><?= number($stats['total']) ?></strong></div>
    <div class="kpi"><span class="kpi-label">Në dispozicion</span><strong><?= number($stats['available']) ?></strong></div>
    <div class="kpi"><span class="kpi-label">Të verifikuara</span><strong><?= number($stats['verified']) ?></strong></div>
    <div class="kpi"><span class="kpi-label">Çmimi mesatar i shitjes</span><strong><?= e(money(round((float) $stats['avg_sale_price']), 'sale')) ?></strong></div>
</div>

<div class="toolbar">
    <nav class="tabs" aria-label="Moderimi">
        <a href="<?= e($tab('')) ?>"<?= $filters['moderation'] === '' ? ' aria-current="page"' : '' ?>>Të gjitha</a>
        <a href="<?= e($tab('pending')) ?>"<?= $filters['moderation'] === 'pending' ? ' aria-current="page"' : '' ?>>Në pritje <?php if ($stats['pending']): ?><span class="tab-count"><?= (int) $stats['pending'] ?></span><?php endif; ?></a>
        <a href="<?= e($tab('approved')) ?>"<?= $filters['moderation'] === 'approved' ? ' aria-current="page"' : '' ?>>Të aprovuara</a>
        <a href="<?= e($tab('rejected')) ?>"<?= $filters['moderation'] === 'rejected' ? ' aria-current="page"' : '' ?>>Të refuzuara</a>
    </nav>
    <a class="btn btn-primary" href="<?= e(url('/admin/listings/new')) ?>"><?= icon('plus') ?>Pronë e re</a>
</div>

<form class="filter-row" method="get">
    <?php if ($filters['moderation']): ?><input type="hidden" name="moderation" value="<?= e($filters['moderation']) ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Titulli, adresa ose përshkrimi" aria-label="Kërko pronat">
    <select name="location" aria-label="Qyteti" data-autosubmit>
        <option value="">Të gjitha qytetet</option>
        <?php foreach ($locations as $loc): ?><option value="<?= (int) $loc['id'] ?>"<?= (string) $filters['location'] === (string) $loc['id'] ? ' selected' : '' ?>><?= e($loc['name']) ?></option><?php endforeach; ?>
    </select>
    <select name="status" aria-label="Statusi" data-autosubmit>
        <option value="">Çdo status</option>
        <?php foreach (ListingRepository::STATUSES as $key => $label): ?><option value="<?= $key ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-ghost" type="submit"><?= icon('search') ?>Kërko</button>
</form>

<div class="panel panel-flush">
    <?php if ($listings): ?>
    <div class="table-wrap">
    <table class="table table-listings">
        <thead><tr><th>Prona</th><th>Publikuar nga</th><th>Moderimi</th><th>Statusi</th><th class="num">Shikime</th><th><span class="sr-only">Veprime</span></th></tr></thead>
        <tbody>
        <?php foreach ($listings as $l): $id = (int) $l['id']; ?>
            <tr>
                <td>
                    <div class="row-media">
                        <img src="<?= e(upload_url($l['cover'])) ?>" alt="" width="64" height="44" loading="lazy">
                        <div>
                            <a href="<?= e(url('/admin/listings/' . $id)) ?>"><strong><?= e($l['title']) ?></strong></a>
                            <span class="muted"><?= e(money($l['price'], $l['purpose'])) ?> · <?= e($l['type_name']) ?> · <?= e($l['location_name']) ?></span>
                            <span class="row-tags">
                                <?php if ($l['is_verified']): ?><span class="pill pill-verified"><?= icon('badge-check') ?>E verifikuar</span><?php endif; ?>
                                <?php if ($l['is_featured']): ?><span class="pill pill-muted"><?= icon('star') ?>E përzgjedhur</span><?php endif; ?>
                            </span>
                        </div>
                    </div>
                </td>
                <td><?= $l['owner_name'] ? e($l['owner_name']) . '<span class="muted block">Pronar privat</span>' : e($l['agent_name'] ?? '–') . '<span class="muted block">' . e($l['agency_name'] ?? 'Agjent') . '</span>' ?></td>
                <td>
                    <span class="pill <?= ['approved' => 'pill', 'pending' => 'pill-warn', 'rejected' => 'pill-danger'][$l['moderation']] ?>"><?= e(ListingRepository::MODERATION[$l['moderation']]) ?></span>
                    <?php if ($l['moderation'] === 'pending'): ?>
                        <form method="post" action="<?= e(url('/admin/listings/' . $id . '/moderate')) ?>" class="inline-form">
                            <?= csrf_field() ?><input type="hidden" name="decision" value="approved">
                            <button class="link-btn" type="submit"<?= $disabled ?>>Aprovo</button>
                        </form>
                    <?php endif; ?>
                </td>
                <td>
                    <form method="post" action="<?= e(url('/admin/listings/' . $id . '/status')) ?>">
                        <?= csrf_field() ?>
                        <select name="status" class="status-select status-<?= e($l['status']) ?>" data-autosubmit aria-label="Statusi"<?= $disabled ?>>
                            <?php foreach (ListingRepository::STATUSES as $key => $label): ?><option value="<?= $key ?>"<?= $l['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                        </select>
                    </form>
                </td>
                <td class="num"><?= number($l['views']) ?></td>
                <td class="row-actions">
                    <form method="post" action="<?= e(url('/admin/listings/' . $id . '/verify')) ?>">
                        <?= csrf_field() ?><button class="icon-btn<?= $l['is_verified'] ? ' is-on' : '' ?>" type="submit" title="<?= $l['is_verified'] ? 'Hiq verifikimin' : 'Shëno si të verifikuar' ?>"<?= $disabled ?>><?= icon('badge-check') ?><span class="sr-only">Verifiko</span></button>
                    </form>
                    <form method="post" action="<?= e(url('/admin/listings/' . $id . '/feature')) ?>">
                        <?= csrf_field() ?><button class="icon-btn<?= $l['is_featured'] ? ' is-on' : '' ?>" type="submit" title="<?= $l['is_featured'] ? 'Hiq nga të përzgjedhurat' : 'Shfaq në faqen kryesore' ?>"<?= $disabled ?>><?= icon('star') ?><span class="sr-only">Përzgjidh</span></button>
                    </form>
                    <?php if ($l['moderation'] === 'approved'): ?><a class="icon-btn" href="<?= e(listing_url($l)) ?>" target="_blank" rel="noopener" title="Shiko në faqe"><?= icon('external-link') ?><span class="sr-only">Shiko</span></a><?php endif; ?>
                    <a class="icon-btn" href="<?= e(url('/admin/listings/' . $id)) ?>" title="Ndrysho"><?= icon('pencil') ?><span class="sr-only">Ndrysho</span></a>
                    <form method="post" action="<?= e(url('/admin/listings/' . $id . '/delete')) ?>" data-confirm="Ta fshijmë “<?= e($l['title']) ?>” bashkë me fotot?">
                        <?= csrf_field() ?><button class="icon-btn icon-btn-danger" type="submit" title="Fshi"<?= $disabled ?>><?= icon('trash-2') ?><span class="sr-only">Fshi</span></button>
                    </form>
                </td>
            </tr>
            <?php if ($l['moderation'] === 'rejected' && $l['moderation_note']): ?>
                <tr class="row-note"><td colspan="6"><?= icon('circle-alert') ?>Arsyeja: <?= e($l['moderation_note']) ?></td></tr>
            <?php endif; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php else: ?>
        <?php partial('empty', ['icon' => 'search-x', 'title' => 'Asnjë pronë', 'text' => 'Ndryshoni filtrat ose kërkimin.']) ?>
    <?php endif; ?>
</div>
<div class="list-footer">
    <span class="muted"><?= $pager->total ? $pager->from() . '–' . $pager->to() . ' nga ' . $pager->total : '' ?></span>
    <?php partial('pagination', ['pager' => $pager]); ?>
</div>
