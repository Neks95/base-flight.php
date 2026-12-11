<?php
$sortKey = (string) ($sort_key ?? '');
$sortLabel = (string) ($sort_label ?? '');
$isSorted = ($sort ?? '') === $sortKey;
$nextDirection = $isSorted && ($dir ?? 'asc') === 'asc' ? 'desc' : 'asc';
$sortQuery = [];
foreach ($_GET as $key => $value) {
    if ($key === 'page' || !is_scalar($value) || (string) $value === '') {
        continue;
    }
    $sortQuery[$key] = (string) $value;
}
$sortQuery['sort'] = $sortKey;
$sortQuery['dir'] = $nextDirection;
$sortUrl = (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/') . '?' . http_build_query($sortQuery);
?>
<th scope="col" <?= $isSorted ? 'aria-sort="' . (($dir ?? 'asc') === 'asc' ? 'ascending' : 'descending') . '"' : '' ?>><a class="table-sort-link" href="<?= htmlspecialchars($sortUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($sortLabel, ENT_QUOTES, 'UTF-8') ?> <span aria-hidden="true"><?= $isSorted ? (($dir ?? 'asc') === 'asc' ? '↑' : '↓') : '↕' ?></span></a></th>
