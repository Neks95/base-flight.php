<div class="empty-state">
    <h1 class="h3"><?= htmlspecialchars($page_title ?? 'Une erreur est survenue', ENT_QUOTES, 'UTF-8') ?></h1>
    <p class="text-secondary"><?= htmlspecialchars($message ?? 'L’action n’a pas pu être effectuée. Veuillez réessayer.', ENT_QUOTES, 'UTF-8') ?></p>
    <a class="btn btn-primary" href="/trajets">Retour aux trajets</a>
</div>
