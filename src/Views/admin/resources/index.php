<?php
/** @var string $resource @var array $config @var array $rows @var RealEstate\Core\Paginator $pager @var string $q */
$format = static function (string $column, array $row): string {
    $value = $row[$column] ?? null;
    return match (true) {
        in_array($column, ['is_verified', 'has_rooms'], true) => (int) $value === 1 ? '<span class="pill">Po</span>' : '<span class="muted">Jo</span>',
        $column === 'usage' => (string) (int) $value,
        $value === null || $value === '' => '<span class="muted">–</span>',
        default => e((string) $value),
    };
};
$canEdit = is_admin();
?>
<div class="toolbar">
    <form class="toolbar-search" method="get">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Kërko te <?= e(mb_strtolower($config['title'])) ?>" aria-label="Kërko">
    </form>
    <a class="btn btn-primary" href="<?= e(url("/admin/{$resource}/new")) ?>"><?= icon('plus') ?><?= e($config['new']) ?></a>
</div>

<div class="panel panel-flush">
    <?php if ($rows): ?>
        <div class="table-wrap">
        <table class="table">
            <thead><tr>
                <?php foreach ($config['columns'] as $column => $label): ?>
                    <th<?= $column === 'usage' ? ' class="num"' : '' ?>><?= e($label) ?></th>
                <?php endforeach; ?>
                <th><span class="sr-only">Veprime</span></th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $row): $editUrl = url("/admin/{$resource}/" . (int) $row['id']); ?>
                <tr>
                    <?php foreach (array_keys($config['columns']) as $i => $column): ?>
                        <td<?= $column === 'usage' ? ' class="num"' : '' ?>>
                            <?php if ($i === 0): ?>
                                <div class="row-person">
                                    <?php if ($resource === 'agents'): ?><?= avatar($row['name'], $row['photo'] ?? null) ?><?php elseif ($resource === 'types' && !empty($row['icon'])): ?><span class="mini-icon"><?= icon($row['icon']) ?></span><?php endif; ?>
                                    <a href="<?= e($editUrl) ?>"><strong><?= $format($column, $row) ?></strong></a>
                                </div>
                            <?php else: ?>
                                <?= $format($column, $row) ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="row-actions">
                        <?php if (!empty($config['public']) && !empty($row['slug'])): ?>
                            <a class="icon-btn" href="<?= e(url($config['public'] . $row['slug'])) ?>" target="_blank" rel="noopener" title="Shiko në faqe"><?= icon('external-link') ?><span class="sr-only">Shiko</span></a>
                        <?php endif; ?>
                        <a class="icon-btn" href="<?= e($editUrl) ?>" title="Ndrysho"><?= icon('pencil') ?><span class="sr-only">Ndrysho</span></a>
                        <form method="post" action="<?= e(url("/admin/{$resource}/" . (int) $row['id'] . '/delete')) ?>" data-confirm="Ta fshijmë “<?= e($row['name'] ?? '') ?>”?">
                            <?= csrf_field() ?>
                            <button class="icon-btn icon-btn-danger" type="submit" title="Fshi"<?= $canEdit ? '' : ' disabled' ?>><?= icon('trash-2') ?><span class="sr-only">Fshi</span></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php else: ?>
        <?php partial('empty', ['icon' => 'search-x', 'title' => 'Asgjë këtu', 'text' => $q !== '' ? 'Provoni një kërkim tjetër.' : 'Shtoni të parin me butonin lart.']) ?>
    <?php endif; ?>
</div>
<div class="list-footer">
    <span class="muted"><?= $pager->total ? $pager->from() . '–' . $pager->to() . ' nga ' . $pager->total : '' ?></span>
    <?php partial('pagination', ['pager' => $pager]); ?>
</div>
