<a class="btn btn-link px-0 mb-3" href="/trajets/<?= (int) $trajet['id'] ?>">← Retour au trajet</a>
<div class="row justify-content-center"><div class="col-lg-8"><div class="card border-danger"><div class="card-body p-4">
    <h1 class="h3 text-danger">Supprimer le trajet</h1>
    <p class="lead"><?= htmlspecialchars($trajet['ville_depart'] . ' → ' . $trajet['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?><br><small class="text-secondary">Départ le <?= htmlspecialchars(date('d/m/Y à H:i', strtotime($trajet['date_depart'])), ENT_QUOTES, 'UTF-8') ?></small></p>
    <div class="alert alert-warning">La suppression normale est logique. Le trajet sera masqué, mais ses <?= (int) $nombre_reservations ?> reservation(s) et leur historique seront conserves.</div>
    <?php if (!empty($error)): ?><div class="alert alert-warning" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form action="/trajets/<?= (int) $trajet['id'] ?>/supprimer" method="post" data-loading>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" value="1" id="confirmation" name="confirmation" required><label class="form-check-label" for="confirmation">Je confirme la suppression logique de ce trajet.</label></div>
        <button type="submit" class="btn btn-danger">Supprimer logiquement</button>
        <a class="btn btn-outline-secondary" href="/trajets/<?= (int) $trajet['id'] ?>">Annuler</a>
    </form>
    <?php if (($user_role ?? '') === 'administrateur'): ?>
        <hr><h2 class="h5 text-danger">Suppression definitive administrateur</h2>
        <?php if ($nombre_reservations > 0): ?>
            <p class="text-secondary">Impossible : des lignes de reservation sont liees a ce trajet. Elles doivent etre conservees pour l'historique.</p>
        <?php else: ?>
            <p>Cette action efface definitivement le trajet sans reservation.</p>
            <form action="/trajets/<?= (int) $trajet['id'] ?>/suppression-definitive" method="post" data-loading>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-check mb-3"><input class="form-check-input" type="checkbox" value="1" id="confirmation-hard" name="confirmation" required><label class="form-check-label" for="confirmation-hard">Je confirme la suppression definitive.</label></div>
                <button type="submit" class="btn btn-outline-danger">Supprimer definitivement</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div></div></div></div>
