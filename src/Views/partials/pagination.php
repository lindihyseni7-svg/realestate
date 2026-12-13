<?php /** @var RealEstate\Core\Paginator $pager */
if ($pager->pages <= 1) return; ?>
<nav class="pagination" aria-label="Faqet">
    <?php if ($pager->page > 1): ?>
        <a href="<?= e(query_with(['page' => $pager->page - 1])) ?>" rel="prev"><?= icon('chevron-left') ?><span class="sr-only">Faqja e mëparshme</span></a>
    <?php endif; ?>
    <?php for ($i = 1; $i <= $pager->pages; $i++):
        if ($i !== 1 && $i !== $pager->pages && abs($i - $pager->page) > 2) {
            if (abs($i - $pager->page) === 3) echo '<span class="gap">…</span>';
            continue;
        } ?>
        <a href="<?= e(query_with(['page' => $i])) ?>"<?= $i === $pager->page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
    <?php endfor; ?>
    <?php if ($pager->page < $pager->pages): ?>
        <a href="<?= e(query_with(['page' => $pager->page + 1])) ?>" rel="next"><?= icon('chevron-right') ?><span class="sr-only">Faqja tjetër</span></a>
    <?php endif; ?>
</nav>
