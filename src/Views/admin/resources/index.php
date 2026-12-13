<?php
/** @var string $resource @var array $config @var array $rows @var RealEstate\Core\Paginator $pager @var string $q */
$format = static function (string $column, array $row): string {
    $value = $row[$column] ?? null;
    return match (true) {
        $column === 'role' => '<span class="pill' . ($value === 'admin' ? '' : ' pill-muted') . '">' . e(ucfirst((string) $value)) . '</span>'
            . ((int) ($row['status'] ?? 1) === 0 ? ' <span class="pill pill-warn">Disabled</span>' : ''),
        $column === 'last_login_at' => $value ? e(date('j M Y, H:i', strtotime($value))) : '<span class="muted">Never</span>',
        $column === 'usage' => (string) (int) $value,
        default => $value === null || $value === '' ? '<span class="muted">–</span>' : e($value),
    };
};
?>
<div class="toolbar">
    <form class="toolbar-search" method="get">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search <?= e(strtolower($config['title'])) ?>" aria-label="Search">
    </form>
    <a class="btn btn-primary" href="<?= e(url("/admin/{$resource}/new")) ?>"><?= icon('plus') ?>New <?= e($config['singular']) ?></a>
</div>

<div class="panel panel-flush">
    <?php if ($rows): ?>
        <table class="table">
            <thead><tr>
                <?php foreach ($config['columns'] as $column => $label): ?>
                    <th<?= $column === 'usage' ? ' class="num"' : '' ?>><?= e($label) ?></th>
                <?php endforeach; ?>
                <th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <?php foreach (array_keys($config['columns']) as $i => $column): ?>
                        <td<?= $column === 'usage' ? ' class="num"' : '' ?>>
                            <?php if ($i === 0): ?>
                                <a href="<?= e(url("/admin/{$resource}/" . (int) $row['id'])) ?>"><strong><?= $format($column, $row) ?></strong></a>
                            <?php else: ?>
                                <?= $format($column, $row) ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="row-actions">
                        <a class="icon-btn" href="<?= e(url("/admin/{$resource}/" . (int) $row['id'])) ?>" title="Edit"><?= icon('pencil') ?></a>
                        <form method="post" action="<?= e(url("/admin/{$resource}/" . (int) $row['id'] . '/delete')) ?>" data-confirm="Delete this <?= e($config['singular']) ?>?">
                            <?= csrf_field() ?>
                            <button class="icon-btn icon-btn-danger" type="submit" title="Delete"<?= is_admin() ? '' : ' disabled' ?>><?= icon('trash-2') ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="empty">Nothing here yet.</p>
    <?php endif; ?>
</div>
<div class="list-footer">
    <span class="muted"><?= $pager->total ? $pager->from() . '–' . $pager->to() . ' of ' . $pager->total : '' ?></span>
    <?php partial('pagination', ['pager' => $pager]); ?>
</div>
