<?php
$statuts = [
    'programme' => ['Programmé', 'text-bg-primary'],
    'en_cours' => ['En cours', 'text-bg-info'],
    'termine' => ['Terminé', 'text-bg-secondary'],
    'annule' => ['Annulé', 'text-bg-danger'],
];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h2 mb-1">Trajets taxi-brousse</h1>
        <p class="text-secondary mb-0">Consultez les départs, les tarifs et les places disponibles.</p>
    </div>
    <?php if (in_array($user_role ?? '', ['gestionnaire', 'administrateur'], true)): ?>
        <a class="btn btn-primary" href="/trajets/nouveau">Nouveau trajet</a>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/search-form.php'; ?>
<?php if (empty($trajets)): ?>
    <div class="empty-state">
        <h2 class="h5">Aucun trajet enregistré</h2>
        <p class="text-secondary">Les prochains départs apparaîtront ici.</p>
        <?php if (in_array($user_role ?? '', ['gestionnaire', 'administrateur'], true)): ?>
            <a class="btn btn-primary" href="/trajets/nouveau">Créer le premier trajet</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                <tr>
                    <th scope="col">Itinéraire</th>
                    <th scope="col">Départ</th>
                    <th scope="col">Véhicule</th>
                    <th scope="col">Places</th>
                    <th scope="col">Tarif</th>
                    <th scope="col">Statut</th>
                    <th scope="col"><span class="visually-hidden">Action</span></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($trajets as $trajet): ?>
                    <?php $statut = $statuts[$trajet['statut']] ?? [$trajet['statut'], 'text-bg-secondary']; ?>
                    <tr>
                        <td class="fw-semibold">
                            <?= htmlspecialchars($trajet['ville_depart'], ENT_QUOTES, 'UTF-8') ?>
                            <span aria-hidden="true">→</span>
                            <?= htmlspecialchars($trajet['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($trajet['date_depart'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($trajet['immatriculation'], ENT_QUOTES, 'UTF-8') ?><br><small class="text-secondary"><?= htmlspecialchars($trajet['categorie_libelle'], ENT_QUOTES, 'UTF-8') ?></small></td>
                        <td><?= (int) $trajet['places_disponibles'] ?> / <?= (int) $trajet['capacite'] ?></td>
                        <td class="price"><?= number_format((int) $trajet['prix'], 0, ',', ' ') ?> Ar</td>
                        <td><span class="badge <?= $statut[1] ?>"><?= htmlspecialchars($statut[0], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="/trajets/<?= (int) $trajet['id'] ?>">Détails</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/pagination.php'; ?>
