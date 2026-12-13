<?php
/** @var array $users @var RealEstate\Core\Paginator $pager @var string $q @var string $role */
use RealEstate\Repositories\UserRepository;
$me = auth_id();
$canEdit = is_admin();
?>
<div class="toolbar">
    <nav class="tabs" aria-label="Roli">
        <a href="<?= e(url('/admin/users')) ?>"<?= $role === '' ? ' aria-current="page"' : '' ?>>Të gjithë</a>
        <?php foreach (UserRepository::ROLES as $key => $label): ?>
            <a href="<?= e(url('/admin/users?role=' . $key)) ?>"<?= $role === $key ? ' aria-current="page"' : '' ?>><?= e($key === 'viewer' ? 'Admin demo' : $label) ?></a>
        <?php endforeach; ?>
    </nav>
    <form class="toolbar-search" method="get">
        <?php if ($role): ?><input type="hidden" name="role" value="<?= e($role) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Emri ose email-i" aria-label="Kërko përdoruesit">
    </form>
</div>

<div class="panel panel-flush">
    <?php if ($users): ?>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Përdoruesi</th><th>Roli</th><th class="num">Prona</th><th class="num">Favorite</th><th>Kyçja e fundit</th><th>Statusi</th><th><span class="sr-only">Veprime</span></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u):
            $id = (int) $u['id'];
            $name = $u['first_name'] . ' ' . $u['last_name'];
            $locked = !$canEdit || $id === $me || (int) $u['is_protected'] === 1;
            $disabled = $locked ? ' disabled' : ''; ?>
            <tr class="<?= (int) $u['status'] === 0 ? 'is-muted' : '' ?>">
                <td>
                    <div class="row-person">
                        <?= avatar($name) ?>
                        <div>
                            <strong><?= e($name) ?></strong><?php if ($id === $me): ?> <span class="pill pill-muted">Ju</span><?php endif; ?><?php if ((int) $u['is_protected'] === 1): ?> <span class="pill pill-muted" title="Llogari demo e mbrojtur"><?= icon('lock') ?>Demo</span><?php endif; ?>
                            <span class="muted block"><?= e($u['email']) ?><?= $u['city'] ? ' · ' . e($u['city']) : '' ?></span>
                        </div>
                    </div>
                </td>
                <td>
                    <form method="post" action="<?= e(url('/admin/users/' . $id . '/role')) ?>">
                        <?= csrf_field() ?>
                        <select name="role" data-autosubmit aria-label="Roli i <?= e($name) ?>"<?= $disabled ?>>
                            <?php foreach (UserRepository::ROLES as $key => $label): ?><option value="<?= $key ?>"<?= $u['role'] === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                        </select>
                    </form>
                </td>
                <td class="num"><?php if ((int) $u['listing_count']): ?><a href="<?= e(url('/admin/listings?owner=' . $id)) ?>" title="Pronat e këtij përdoruesi"><?= (int) $u['listing_count'] ?></a><?php else: ?>0<?php endif; ?></td>
                <td class="num"><?= (int) $u['favorite_count'] ?></td>
                <td class="muted"><?= $u['last_login_at'] ? e(time_ago($u['last_login_at'])) : 'Asnjëherë' ?><span class="block small">Regjistruar <?= e(date_sq($u['created_at'])) ?></span></td>
                <td><?= (int) $u['status'] === 1 ? '<span class="pill">Aktiv</span>' : '<span class="pill pill-danger">I pezulluar</span>' ?></td>
                <td class="row-actions">
                    <form method="post" action="<?= e(url('/admin/users/' . $id . '/status')) ?>">
                        <?= csrf_field() ?><input type="hidden" name="status" value="<?= (int) $u['status'] === 1 ? '0' : '1' ?>">
                        <button class="icon-btn" type="submit" title="<?= (int) $u['status'] === 1 ? 'Pezullo' : 'Aktivizo' ?>"<?= $disabled ?>><?= icon((int) $u['status'] === 1 ? 'user-x' : 'user-check') ?><span class="sr-only"><?= (int) $u['status'] === 1 ? 'Pezullo' : 'Aktivizo' ?></span></button>
                    </form>
                    <form method="post" action="<?= e(url('/admin/users/' . $id . '/delete')) ?>" data-confirm="Ta fshijmë llogarinë e <?= e($name) ?>? Fshihen edhe pronat, favoritet dhe mesazhet e tij/saj.">
                        <?= csrf_field() ?><button class="icon-btn icon-btn-danger" type="submit" title="Fshi"<?= $disabled ?>><?= icon('trash-2') ?><span class="sr-only">Fshi</span></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php else: ?>
        <?php partial('empty', ['icon' => 'users', 'title' => 'Asnjë përdorues', 'text' => 'Provoni një kërkim tjetër.']) ?>
    <?php endif; ?>
</div>
<div class="list-footer">
    <span class="muted"><?= $pager->total ? $pager->from() . '–' . $pager->to() . ' nga ' . $pager->total : '' ?></span>
    <?php partial('pagination', ['pager' => $pager]); ?>
</div>
