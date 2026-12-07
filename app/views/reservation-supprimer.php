<a class="btn btn-link px-0 mb-3" href="/reservations">← Retour aux réservations</a>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border-danger"><div class="card-body p-4">
            <h1 class="h3 text-danger">Supprimer la réservation</h1>
            <p class="lead mb-1"><?= htmlspecialchars($reservation['reference'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><?= htmlspecialchars($reservation['client_nom'] . ' · ' . $reservation['ville_depart'] . ' → ' . $reservation['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?></p>
            <div class="alert alert-danger" role="alert">
                Cette action est définitive. Les <?= (int) $reservation['nombre_places'] ?> place(s) redeviendront disponibles.
            </div>
            <?php if (!empty($error)): ?><div class="alert alert-warning" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <form action="/reservations/<?= (int) $reservation['id'] ?>/supprimer" method="post" data-loading>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" value="1" id="confirmation" name="confirmation" required>
                    <label class="form-check-label" for="confirmation">Je confirme la suppression de cette réservation.</label>
                </div>
                <button type="submit" class="btn btn-danger">Supprimer définitivement</button>
                <a class="btn btn-outline-secondary" href="/reservations">Annuler</a>
            </form>
        </div></div>
    </div>
</div>
