<?php
$statuts = ['en_attente' => ['En attente', 'text-bg-warning'], 'confirmee' => ['Confirmée', 'text-bg-success'], 'terminee' => ['Terminée', 'text-bg-secondary'], 'annulee' => ['Annulée', 'text-bg-danger']];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div><h1 class="h2 mb-1">Tableau de bord</h1><p class="text-secondary mb-0">Vue d’ensemble de l’activité TaxiBrousse.</p></div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (($user_role ?? '') === 'administrateur'): ?>
            <a class="btn btn-outline-secondary" href="/admin/utilisateurs">Utilisateurs</a>
            <a class="btn btn-outline-secondary" href="/admin/journal">Journal des actions</a>
        <?php endif; ?>
        <a class="btn btn-outline-primary" href="/trajets/nouveau">Nouveau trajet</a>
        <a class="btn btn-primary" href="/reservations/nouvelle">Nouvelle réservation</a>
    </div>
</div>
<form class="card mb-4" method="get" action="/tableau-de-bord"><div class="card-body d-flex flex-wrap align-items-end gap-2">
    <div><label for="periode" class="form-label">Période d’analyse</label><select id="periode" name="periode" class="form-select"><?php foreach ([7 => '7 derniers jours', 30 => '30 derniers jours', 90 => '90 derniers jours', 365 => '12 derniers mois'] as $jours => $libelle): ?><option value="<?= $jours ?>" <?= $periode === $jours ? 'selected' : '' ?>><?= $libelle ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-outline-primary" type="submit">Appliquer</button>
</div></form>
<section aria-labelledby="indicateurs-title"><h2 class="visually-hidden" id="indicateurs-title">Indicateurs clés</h2><div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl"><div class="card h-100 border-start border-primary border-4"><div class="card-body"><h3 class="h6 text-secondary">Trajets à venir</h3><p class="display-6 mb-0" id="indicateur-trajets"><?= (int) $indicateurs['trajets_a_venir'] ?></p></div></div></div>
    <div class="col-sm-6 col-xl"><div class="card h-100 border-start border-success border-4"><div class="card-body"><h3 class="h6 text-secondary">Réservations du jour</h3><p class="display-6 mb-0" id="indicateur-jour"><?= (int) $indicateurs['reservations_du_jour'] ?></p></div></div></div>
    <div class="col-sm-6 col-xl"><div class="card h-100 border-start border-warning border-4"><div class="card-body"><h3 class="h6 text-secondary">En attente</h3><p class="display-6 mb-0" id="indicateur-attente"><?= (int) $indicateurs['reservations_en_attente'] ?></p><small class="text-secondary">sur <?= (int) $periode ?> jours</small></div></div></div>
    <div class="col-sm-6 col-xl"><div class="card h-100 border-start border-info border-4"><div class="card-body"><h3 class="h6 text-secondary">Recettes</h3><p class="h3 mb-0 price" id="indicateur-recettes"><?= number_format((int) $indicateurs['recettes_periode'], 0, ',', ' ') ?> Ar</p><small class="text-secondary">sur <?= (int) $periode ?> jours</small></div></div></div>
    <div class="col-sm-6 col-xl"><div class="card h-100 border-start border-secondary border-4"><div class="card-body"><h3 class="h6 text-secondary">Places disponibles</h3><p class="display-6 mb-0" id="indicateur-places"><?= (int) $indicateurs['places_disponibles'] ?></p></div></div></div>
</div></section>
<div class="row g-4">
    <div class="col-lg-5"><section class="card h-100"><div class="card-body"><h2 class="h5 card-title">Évolution des réservations</h2><p class="text-secondary small">Période choisie : <?= (int) $periode ?> jours, hors annulations.</p><div class="d-flex flex-column gap-3 mt-4">
        <?php foreach ($graphique as $jour): ?><?php $pourcentage = (int) round(($jour['nombre'] / $maximum_graphique) * 100); ?><div class="d-flex align-items-center gap-2"><span class="chart-label small text-secondary"><?= htmlspecialchars($jour['label'], ENT_QUOTES, 'UTF-8') ?></span><div class="progress flex-grow-1" role="img" aria-label="<?= htmlspecialchars($jour['label'] . ' : ' . $jour['nombre'] . ' réservation(s)', ENT_QUOTES, 'UTF-8') ?>"><div class="progress-bar" style="width: <?= $pourcentage ?>%"></div></div><span class="chart-value text-end fw-semibold"><?= (int) $jour['nombre'] ?></span></div><?php endforeach; ?>
    </div></div></section></div>
    <div class="col-lg-7"><section class="card h-100"><div class="card-body"><div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 card-title mb-0">Réservations récentes</h2><a class="btn btn-sm btn-outline-primary" href="/reservations">Tout voir</a></div>
        <?php if (empty($dernieres_reservations)): ?><div class="empty-state py-4"><p class="mb-0">Aucune réservation enregistrée.</p></div><?php else: ?><div class="table-responsive"><table class="table table-sm mb-0"><thead class="table-light"><tr><th>Client</th><th>Itinéraires</th><th>Montant</th><th>Statut</th></tr></thead><tbody>
        <?php foreach ($dernieres_reservations as $reservation): ?><?php $statut = $statuts[$reservation['statut']] ?? [$reservation['statut_libelle'], 'text-bg-secondary']; ?><tr><td><a href="/reservations/<?= (int) $reservation['id'] ?>"><?= htmlspecialchars($reservation['client_nom'], ENT_QUOTES, 'UTF-8') ?></a><br><small class="text-secondary"><?= htmlspecialchars($reservation['reference'], ENT_QUOTES, 'UTF-8') ?></small></td><td><?= htmlspecialchars($reservation['itineraires'] ?: 'Aucun', ENT_QUOTES, 'UTF-8') ?></td><td class="price"><?= number_format((int) $reservation['montant_total'], 0, ',', ' ') ?> Ar</td><td><span class="badge <?= $statut[1] ?>"><?= htmlspecialchars($statut[0], ENT_QUOTES, 'UTF-8') ?></span></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </div></section></div>
</div>
