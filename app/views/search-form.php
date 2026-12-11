<form method="get" class="card card-body mb-3" role="search" data-debounce-search>
    <?php if (!empty($sort)): ?><input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
    <?php if (!empty($dir)): ?><input type="hidden" name="dir" value="<?= htmlspecialchars($dir, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg">
            <label for="list-search" class="form-label">Rechercher dans la liste</label>
            <input id="list-search" class="form-control" type="search" name="q" value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Mot-clé…">
        </div>
        <?php foreach (($filter_fields ?? []) as $key => $field): ?>
            <div class="col-12 col-sm-6 col-lg-auto">
                <label for="filter-<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" class="form-label"><?= htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8') ?></label>
                <?php if (($field['type'] ?? 'select') === 'text'): ?>
                    <input id="filter-<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" class="form-control" type="search" name="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($filters[$key] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php elseif (($field['type'] ?? '') === 'date'): ?>
                    <input id="filter-<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" class="form-control" type="date" name="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($filters[$key] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php else: ?>
                    <select id="filter-<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" class="form-select" name="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>">
                        <option value="">Tous</option>
                        <?php foreach ($field['options'] as $value => $label): ?>
                            <option value="<?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?>" <?= (string) ($filters[$key] ?? '') === (string) $value ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <div class="col-12 col-sm-auto d-flex gap-2">
            <button class="btn btn-outline-primary" type="submit">Filtrer</button>
            <?php if (!empty($search) || array_filter($filters ?? [])): ?>
                <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/', ENT_QUOTES, 'UTF-8') ?>">Effacer</a>
            <?php endif; ?>
        </div>
    </div>
</form>
