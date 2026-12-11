<?php $totalPlaces = array_sum(array_map('intval', array_column($lignes, 'nombre_places'))); ?>
<a class="btn btn-link px-0 mb-3" href="/reservations">← Retour aux réservations</a>
<div class="row justify-content-center"><div class="col-lg-8"><div class="card border-danger"><div class="card-body p-4">
    <h1 class="h3 text-danger">Supprimer la réservation</h1>
    <p class="lead"><?= htmlspecialchars($reservation['reference'] . ' · ' . $reservation['client_nom'], ENT_QUOTES, 'UTF-8') ?></p>
    <p><?= count($lignes) ?> ligne(s), <?= (int) $totalPlaces ?> place(s), <?= number_format((int) $reservation['montant_total'], 0, ',', ' ') ?> Ar.</p>
    <?php if (!empty($error)): ?><div class="alert alert-warning" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <div class="alert alert-warning">La suppression normale est logique : la réservation et ses lignes restent en base, mais elle est masquée et ses places sont libérées.</div>
    <form action="/reservations/<?= (int) $reservation['id'] ?>/supprimer" method="post" data-loading>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" value="1" id="confirmation" name="confirmation" required><label class="form-check-label" for="confirmation">Je confirme la suppression logique.</label></div>
        <button type="submit" class="btn btn-danger">Supprimer logiquement</button>
    </form>
    <?php if (($user_role ?? '') === 'administrateur'): ?>
        <hr><h2 class="h5 text-danger">Suppression définitive administrateur</h2><p>Cette action efface la réservation et cascade vers ses propres lignes.</p>
        <form action="/reservations/<?= (int) $reservation['id'] ?>/suppression-definitive" method="post" data-loading>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" value="1" id="confirmation-hard" name="confirmation" required><label class="form-check-label" for="confirmation-hard">Je confirme la suppression définitive.</label></div>
            <button type="submit" class="btn btn-outline-danger">Supprimer définitivement</button>
        </form>
    <?php endif; ?>
</div></div></div></div>
