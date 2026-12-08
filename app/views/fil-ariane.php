<?php if (!empty($breadcrumbs)): ?>
    <nav aria-label="Fil d'Ariane" class="mb-3">
        <ol class="breadcrumb mb-0">
            <?php foreach ($breadcrumbs as $item): ?>
                <?php if (!empty($item['url'])): ?>
                    <li class="breadcrumb-item"><a href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></a></li>
                <?php else: ?>
                    <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ol>
    </nav>
<?php endif; ?>
