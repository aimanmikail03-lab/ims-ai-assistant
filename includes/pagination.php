<?php
// ============================================================
// IMS — Compact sliding-window pagination helper
// Usage: renderPager($pages, $page, ['q'=>$search, ...])
// Shows max 5 numbered pages + prev/next + jump-5 arrows + ellipsis.
// ============================================================

function renderPager(int $pages, int $page, array $qp = []): void
{
    if ($pages <= 1) return;

    $url = function (int $p) use ($qp) {
        return '?' . http_build_query(array_merge($qp, ['p' => $p]));
    };
    $link = function (int $p, string $label, string $extra = '') use ($url, $page) {
        return '<a href="' . htmlspecialchars($url($p)) . '" class="page-btn ' . ($p === $page ? 'active ' : '') . $extra . '">' . $label . '</a>';
    };
    $ell = fn() => '<span class="page-ellipsis">…</span>';

    // Sliding window of 5, centered on current page
    $win = 5;
    $start = max(1, $page - intdiv($win, 2));
    $end   = min($pages, $start + $win - 1);
    $start = max(1, $end - $win + 1);

    $canPrev = $page > 1;
    $canNext = $page < $pages;
    $canPrevJump = ($page - $win) >= 1;
    $canNextJump = ($page + $win) <= $pages;

    echo '<div class="pagination">';

    if ($canPrevJump) {
        echo '<a href="' . htmlspecialchars($url(max(1, $page - $win))) . '" class="page-btn page-arrow" title="Previous 5 pages">&laquo;</a>';
    }
    if ($canPrev) {
        echo '<a href="' . htmlspecialchars($url($page - 1)) . '" class="page-btn page-arrow" title="Previous page">&lsaquo;</a>';
    }

    // First page when it falls outside the window
    if ($start > 1) {
        echo $link(1, '1');
        if ($start > 2) echo $ell();
    }

    for ($i = $start; $i <= $end; $i++) {
        echo $link($i, (string)$i);
    }

    // Last page when it falls outside the window
    if ($end < $pages) {
        if ($end < $pages - 1) echo $ell();
        echo $link($pages, (string)$pages);
    }

    if ($canNext) {
        echo '<a href="' . htmlspecialchars($url($page + 1)) . '" class="page-btn page-arrow" title="Next page">&rsaquo;</a>';
    }
    if ($canNextJump) {
        echo '<a href="' . htmlspecialchars($url(min($pages, $page + $win))) . '" class="page-btn page-arrow" title="Next 5 pages">&raquo;</a>';
    }

    echo '</div>';
}