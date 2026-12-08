<?php if (($pagination['total_pages'] ?? 1) > 1): ?>
    <?php
    $currentPage = (int) $pagination['page'];
    $totalPages = (int) $pagination['total_pages'];
    $firstPage = max(1, min($currentPage - 2, $totalPages - 4));
    $lastPage = min($totalPages, $firstPage + 4);
    $searchQuery = !empty($search) ? '&q=' . rawurlencode($search) : '';
    ?>
    <nav class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3" aria-label="Pagination">
        <small class="text-secondary"><?= (int) $pagination['total_items'] ?> résultats · page <?= $currentPage ?> sur <?= $totalPages ?></small>
        <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="?page=<?= max(1, $currentPage - 1) ?><?= $searchQuery ?>" <?= $currentPage <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Précédent</a>
            </li>
            <?php for ($number = $firstPage; $number <= $lastPage; $number++): ?>
                <li class="page-item <?= $number === $currentPage ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $number ?><?= $searchQuery ?>" <?= $number === $currentPage ? 'aria-current="page"' : '' ?>><?= $number ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                <a class="page-link" href="?page=<?= min($totalPages, $currentPage + 1) ?><?= $searchQuery ?>" <?= $currentPage >= $totalPages ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Suivant</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>
