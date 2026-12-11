<div class="empty-state">
    <p class="display-4 text-primary mb-2">404</p>
    <h1 class="h3">Page introuvable</h1>
    <p class="text-secondary"><?= htmlspecialchars($message ?? 'La page demandée est introuvable.', ENT_QUOTES, 'UTF-8') ?></p>
    <a class="btn btn-primary" href="/trajets">Voir les trajets</a>
</div>
