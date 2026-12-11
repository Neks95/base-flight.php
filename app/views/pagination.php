<?php if (($pagination['total_pages'] ?? 1) > 1): ?>
    <?php
    $currentPage = (int) $pagination['page'];
    $totalPages = (int) $pagination['total_pages'];
    $firstPage = max(1, min($currentPage - 2, $totalPages - 4));
    $lastPage = min($totalPages, $firstPage + 4);
    $queryParameters = [];
    foreach ([
        'q', 'status', 'city_id', 'vehicle_id', 'departure_from', 'departure_to',
        'client_id', 'reserved_from', 'reserved_to', 'client_name', 'reservation_count',
        'last_reserved_from', 'last_reserved_to', 'role', 'category_id', 'sort', 'dir',
    ] as $key) {
        if (isset($_GET[$key]) && is_scalar($_GET[$key]) && (string) $_GET[$key] !== '') {
            $queryParameters[$key] = (string) $_GET[$key];
        }
    }
    $pageUrl = static function (int $targetPage) use ($queryParameters): string {
        return '?' . http_build_query($queryParameters + ['page' => $targetPage]);
    };
    ?>
    <nav class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3" aria-label="Pagination">
        <small class="text-secondary"><?= (int) $pagination['total_items'] ?> résultats · page <?= $currentPage ?> sur <?= $totalPages ?></small>
        <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= htmlspecialchars($pageUrl(max(1, $currentPage - 1)), ENT_QUOTES, 'UTF-8') ?>" <?= $currentPage <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Précédent</a>
            </li>
            <?php for ($number = $firstPage; $number <= $lastPage; $number++): ?>
                <li class="page-item <?= $number === $currentPage ? 'active' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars($pageUrl($number), ENT_QUOTES, 'UTF-8') ?>" <?= $number === $currentPage ? 'aria-current="page"' : '' ?>><?= $number ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= htmlspecialchars($pageUrl(min($totalPages, $currentPage + 1)), ENT_QUOTES, 'UTF-8') ?>" <?= $currentPage >= $totalPages ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Suivant</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>
