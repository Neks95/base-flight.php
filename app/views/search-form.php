<form method="get" class="mb-3" role="search">
    <label for="list-search" class="form-label">Rechercher dans la liste</label>
    <div class="input-group">
        <input id="list-search" class="form-control" type="search" name="q" value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Mot-clé…">
        <button class="btn btn-outline-primary" type="submit">Rechercher</button>
        <?php if (!empty($search)): ?>
            <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/', ENT_QUOTES, 'UTF-8') ?>">Effacer</a>
        <?php endif; ?>
    </div>
</form>
