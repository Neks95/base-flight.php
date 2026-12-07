<?php
$statuts = [
    'en_attente' => ['En attente', 'text-bg-warning'],
    'confirmee' => ['Confirmée', 'text-bg-success'],
    'annulee' => ['Annulée', 'text-bg-danger'],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h2 mb-1">Tableau de bord</h1>
        <p class="text-secondary mb-0">Vue d’ensemble de l’activité TaxiBrousse.</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-primary" href="/trajets/nouveau">Nouveau trajet</a>
        <a class="btn btn-primary" href="/reservations/nouvelle">Nouvelle réservation</a>
    </div>
</div>

<section aria-labelledby="indicateurs-title">
    <h2 class="visually-hidden" id="indicateurs-title">Indicateurs clés</h2>
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-start border-primary border-4"><div class="card-body">
                <h3 class="h6 text-secondary">Trajets à venir</h3>
                <p class="display-6 mb-0" id="indicateur-trajets"><?= (int) $indicateurs['trajets_a_venir'] ?></p>
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-start border-success border-4"><div class="card-body">
                <h3 class="h6 text-secondary">Réservations confirmées</h3>
                <p class="display-6 mb-0" id="indicateur-reservations"><?= (int) $indicateurs['reservations_confirmees'] ?></p>
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-start border-info border-4"><div class="card-body">
                <h3 class="h6 text-secondary">Recettes confirmées</h3>
                <p class="h3 mb-0 price" id="indicateur-recettes"><?= number_format((int) $indicateurs['recettes_confirmees'], 0, ',', ' ') ?> Ar</p>
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-start border-warning border-4"><div class="card-body">
                <h3 class="h6 text-secondary">Places disponibles</h3>
                <p class="display-6 mb-0" id="indicateur-places"><?= (int) $indicateurs['places_disponibles'] ?></p>
                <small class="text-secondary">sur les trajets à venir</small>
            </div></div>
        </div>
    </div>
</section>

<div class="row g-4">
    <div class="col-lg-5">
        <section class="card h-100" aria-labelledby="graphique-title">
            <div class="card-body">
                <h2 class="h5 card-title" id="graphique-title">Réservations des 7 derniers jours</h2>
                <p class="text-secondary small">Réservations actives, hors annulations.</p>
                <div class="d-flex flex-column gap-3 mt-4">
                    <?php foreach ($graphique as $jour): ?>
                        <?php $pourcentage = (int) round(($jour['nombre'] / $maximum_graphique) * 100); ?>
                        <div class="d-flex align-items-center gap-2">
                            <span class="chart-label small text-secondary"><?= htmlspecialchars($jour['label'], ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="progress flex-grow-1" role="img" aria-label="<?= htmlspecialchars($jour['label'] . ' : ' . $jour['nombre'] . ' réservation(s)', ENT_QUOTES, 'UTF-8') ?>">
                                <div class="progress-bar" style="width: <?= $pourcentage ?>%"></div>
                            </div>
                            <span class="chart-value text-end fw-semibold"><?= (int) $jour['nombre'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </div>
    <div class="col-lg-7">
        <section class="card h-100" aria-labelledby="recentes-title">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 card-title mb-0" id="recentes-title">Réservations récentes</h2>
                    <a class="btn btn-sm btn-outline-primary" href="/reservations">Tout voir</a>
                </div>
                <?php if (empty($dernieres_reservations)): ?>
                    <div class="empty-state py-4"><p class="mb-0">Aucune réservation enregistrée.</p></div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light"><tr><th>Client</th><th>Trajet</th><th>Montant</th><th>Statut</th></tr></thead>
                            <tbody>
                            <?php foreach ($dernieres_reservations as $reservation): ?>
                                <?php $statut = $statuts[$reservation['statut']] ?? [$reservation['statut'], 'text-bg-secondary']; ?>
                                <tr>
                                    <td><?= htmlspecialchars($reservation['client_nom'], ENT_QUOTES, 'UTF-8') ?><br><small class="text-secondary"><?= htmlspecialchars($reservation['reference'], ENT_QUOTES, 'UTF-8') ?></small></td>
                                    <td><a href="/trajets/<?= (int) $reservation['trajet_id'] ?>"><?= htmlspecialchars($reservation['ville_depart'] . ' → ' . $reservation['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?></a></td>
                                    <td class="price"><?= number_format((int) $reservation['montant_total'], 0, ',', ' ') ?> Ar</td>
                                    <td><span class="badge <?= $statut[1] ?>"><?= htmlspecialchars($statut[0], ENT_QUOTES, 'UTF-8') ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
