<a class="btn btn-link px-0 mb-3" href="/trajets/<?= (int) $trajet['id'] ?>">← Retour au trajet</a>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border-danger"><div class="card-body p-4">
            <h1 class="h3 text-danger">Supprimer le trajet</h1>
            <p class="lead">
                <?= htmlspecialchars($trajet['ville_depart'] . ' → ' . $trajet['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?><br>
                <small class="text-secondary">Départ le <?= htmlspecialchars(date('d/m/Y à H:i', strtotime($trajet['date_depart'])), ENT_QUOTES, 'UTF-8') ?></small>
            </p>
            <?php if ($nombre_reservations > 0): ?>
                <div class="alert alert-warning" role="alert">
                    <h2 class="h6">Suppression impossible</h2>
                    <p class="mb-0">Ce trajet est lié à <?= (int) $nombre_reservations ?> réservation(s). Pour préserver l’historique, modifiez son statut en « Annulé » plutôt que de le supprimer.</p>
                </div>
                <a class="btn btn-primary" href="/trajets/<?= (int) $trajet['id'] ?>/modifier">Modifier le statut</a>
            <?php else: ?>
                <div class="alert alert-danger" role="alert">Cette action est définitive. Le trajet ne pourra pas être restauré.</div>
                <?php if (!empty($error)): ?><div class="alert alert-warning" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <form action="/trajets/<?= (int) $trajet['id'] ?>/supprimer" method="post" data-loading>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="confirmation" name="confirmation" required>
                        <label class="form-check-label" for="confirmation">Je confirme la suppression définitive de ce trajet.</label>
                    </div>
                    <button type="submit" class="btn btn-danger">Supprimer définitivement</button>
                    <a class="btn btn-outline-secondary" href="/trajets/<?= (int) $trajet['id'] ?>">Annuler</a>
                </form>
            <?php endif; ?>
        </div></div>
    </div>
</div>
