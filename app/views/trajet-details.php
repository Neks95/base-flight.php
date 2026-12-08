<?php
$statuts = [
    'programme' => ['Programmé', 'text-bg-primary'],
    'en_cours' => ['En cours', 'text-bg-info'],
    'termine' => ['Terminé', 'text-bg-secondary'],
    'annule' => ['Annulé', 'text-bg-danger'],
];
$statut = $statuts[$trajet['statut']] ?? [$trajet['statut'], 'text-bg-secondary'];
$statutsReservation = ['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'terminee' => 'Terminée', 'annulee' => 'Annulée'];
?>
<a class="btn btn-link px-0 mb-3" href="/trajets">← Retour aux trajets</a>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
    <div>
        <h1 class="h2 mb-1">
            <?= htmlspecialchars($trajet['ville_depart'], ENT_QUOTES, 'UTF-8') ?>
            <span aria-hidden="true">→</span>
            <?= htmlspecialchars($trajet['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?>
        </h1>
        <p class="text-secondary mb-0">Départ le <?= htmlspecialchars(date('d/m/Y à H:i', strtotime($trajet['date_depart'])), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge <?= $statut[1] ?> fs-6"><?= htmlspecialchars($statut[0], ENT_QUOTES, 'UTF-8') ?></span>
        <?php if (in_array($user_role ?? '', ['gestionnaire', 'administrateur'], true)): ?>
            <a class="btn btn-outline-primary btn-sm" href="/trajets/<?= (int) $trajet['id'] ?>/modifier">Modifier</a>
            <a class="btn btn-outline-danger btn-sm" href="/trajets/<?= (int) $trajet['id'] ?>/supprimer">Supprimer</a>
        <?php endif; ?>
        <?php if (!empty($user_name) && $trajet['statut'] === 'programme' && strtotime($trajet['date_depart']) >= time() && (int) $trajet['places_disponibles'] > 0): ?>
            <a class="btn btn-primary btn-sm" href="/reservations/nouvelle?trajet_id=<?= (int) $trajet['id'] ?>">Réserver</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <section class="card h-100" aria-labelledby="infos-trajet">
            <div class="card-body">
                <h2 class="h5 card-title" id="infos-trajet">Informations du trajet</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Tarif par place</dt>
                    <dd class="col-sm-8 price"><?= number_format((int) $trajet['prix'], 0, ',', ' ') ?> Ar</dd>
                    <dt class="col-sm-4">Places disponibles</dt>
                    <dd class="col-sm-8"><?= (int) $trajet['places_disponibles'] ?> sur <?= (int) $trajet['capacite'] ?></dd>
                    <dt class="col-sm-4">Catégorie</dt>
                    <dd class="col-sm-8"><span class="badge text-bg-info"><?= htmlspecialchars($trajet['categorie_libelle'], ENT_QUOTES, 'UTF-8') ?></span></dd>
                    <dt class="col-sm-4">Véhicule</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($trajet['marque'] . ' ' . $trajet['modele'] . ' · ' . $trajet['immatriculation'], ENT_QUOTES, 'UTF-8') ?></dd>
                    <dt class="col-sm-4">Chauffeur</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($trajet['chauffeur_nom'], ENT_QUOTES, 'UTF-8') ?></dd>
                    <dt class="col-sm-4">Notes</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($trajet['notes'] ?: 'Aucune note particulière.', ENT_QUOTES, 'UTF-8') ?></dd>
                </dl>
            </div>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="card h-100" aria-labelledby="contact-chauffeur">
            <div class="card-body">
                <h2 class="h5 card-title" id="contact-chauffeur">Contact chauffeur</h2>
                <p class="mb-1"><?= htmlspecialchars($trajet['chauffeur_nom'], ENT_QUOTES, 'UTF-8') ?></p>
                <p class="text-secondary mb-0"><?= htmlspecialchars($trajet['chauffeur_telephone'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </section>
    </div>
</div>

<?php if (!empty($user_name)): ?>
    <section class="mt-4" aria-labelledby="reservations-trajet">
        <h2 class="h4" id="reservations-trajet">Réservations liées</h2>
        <?php if (empty($reservations)): ?>
            <div class="empty-state py-4">
                <p class="mb-0">Aucune réservation pour ce trajet.</p>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light"><tr><th>Référence</th><th>Client</th><th>Places</th><th>Montant</th><th>Statut</th><?php if (in_array($user_role ?? '', ['gestionnaire', 'administrateur'], true)): ?><th><span class="visually-hidden">Action</span></th><?php endif; ?></tr></thead>
                        <tbody>
                        <?php foreach ($reservations as $reservation): ?>
                            <tr>
                                <td><a href="/reservations/<?= (int) $reservation['id'] ?>"><?= htmlspecialchars($reservation['reference'], ENT_QUOTES, 'UTF-8') ?></a></td>
                                <td><?= htmlspecialchars($reservation['client_nom'], ENT_QUOTES, 'UTF-8') ?><br><small class="text-secondary"><?= htmlspecialchars($reservation['client_telephone'], ENT_QUOTES, 'UTF-8') ?></small></td>
                                <td><?= (int) $reservation['nombre_places'] ?></td>
                                <td><?= number_format((int) $reservation['montant_ligne'], 0, ',', ' ') ?> Ar</td>
                                <td><?= htmlspecialchars($reservation['statut_libelle'], ENT_QUOTES, 'UTF-8') ?></td>
                                <?php if (in_array($user_role ?? '', ['gestionnaire', 'administrateur'], true)): ?>
                                    <td><a class="btn btn-sm btn-outline-primary" href="/reservations/<?= (int) $reservation['id'] ?>/modifier">Modifier</a></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
