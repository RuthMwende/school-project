<?php /** @var App\Core\Paginator $p */ ?>
<div class="pagination">
    <div>Showing <?= $p->from() ?>–<?= $p->to() ?> of <?= number_format($p->total) ?></div>
    <?php if ($p->pages() > 1): ?>
        <nav aria-label="Pagination">
            <?php if ($p->page > 1): ?><a href="<?= e(url_with(['page' => $p->page - 1])) ?>" aria-label="Previous">‹</a><?php endif; ?>
            <?php
            $start = max(1, $p->page - 2);
            $end = min($p->pages(), $p->page + 2);
            if ($start > 1) echo '<a href="' . e(url_with(['page' => 1])) . '">1</a>' . ($start > 2 ? '<span class="page">…</span>' : '');
            for ($i = $start; $i <= $end; $i++) {
                echo $i === $p->page
                    ? '<span class="page current" aria-current="page">' . $i . '</span>'
                    : '<a href="' . e(url_with(['page' => $i])) . '">' . $i . '</a>';
            }
            if ($end < $p->pages()) echo ($end < $p->pages() - 1 ? '<span class="page">…</span>' : '') . '<a href="' . e(url_with(['page' => $p->pages()])) . '">' . $p->pages() . '</a>';
            ?>
            <?php if ($p->page < $p->pages()): ?><a href="<?= e(url_with(['page' => $p->page + 1])) ?>" aria-label="Next">›</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
