<?php
$statuts = [
    'en_attente' => ['En attente', 'text-bg-warning'],
    'confirmee' => ['Confirmée', 'text-bg-success'],
    'annulee' => ['Annulée', 'text-bg-danger'],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h2 mb-1">Réservations</h1>
        <p class="text-secondary mb-0">Suivez les places réservées et les montants associés.</p>
    </div>
    <a class="btn btn-primary" href="/reservations/nouvelle">Nouvelle réservation</a>
</div>
<?php include __DIR__ . '/search-form.php'; ?>
<?php if (empty($reservations)): ?>
    <div class="empty-state">
        <h2 class="h5">Aucune réservation</h2>
        <p class="text-secondary">Créez la première réservation pour un trajet disponible.</p>
        <a class="btn btn-primary" href="/reservations/nouvelle">Créer une réservation</a>
    </div>
<?php else: ?>
    <div class="card"><div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Référence</th><th>Trajet</th><th>Client</th><th>Places</th><th>Montant</th><th>Statut</th><?php if (in_array($user_role ?? '', ['gestionnaire', 'administrateur'], true)): ?><th><span class="visually-hidden">Action</span></th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($reservations as $reservation): ?>
                <?php $statut = $statuts[$reservation['statut']] ?? [$reservation['statut'], 'text-bg-secondary']; ?>
                <tr>
                    <td><span class="fw-semibold"><?= htmlspecialchars($reservation['reference'], ENT_QUOTES, 'UTF-8') ?></span><br><small class="text-secondary"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($reservation['reserve_le'])), ENT_QUOTES, 'UTF-8') ?></small></td>
                    <td><a href="/trajets/<?= (int) $reservation['trajet_id'] ?>"><?= htmlspecialchars($reservation['ville_depart'] . ' → ' . $reservation['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?></a><br><small class="text-secondary"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($reservation['date_depart'])), ENT_QUOTES, 'UTF-8') ?></small></td>
                    <td><?= htmlspecialchars($reservation['client_nom'], ENT_QUOTES, 'UTF-8') ?><br><small class="text-secondary"><?= htmlspecialchars($reservation['client_telephone'], ENT_QUOTES, 'UTF-8') ?></small></td>
                    <td><?= (int) $reservation['nombre_places'] ?></td>
                    <td class="price"><?= number_format((int) $reservation['montant_total'], 0, ',', ' ') ?> Ar</td>
                    <td><span class="badge <?= $statut[1] ?>"><?= htmlspecialchars($statut[0], ENT_QUOTES, 'UTF-8') ?></span></td>
                    <?php if (in_array($user_role ?? '', ['gestionnaire', 'administrateur'], true)): ?>
                        <td><div class="d-flex gap-1"><a class="btn btn-sm btn-outline-primary" href="/reservations/<?= (int) $reservation['id'] ?>/modifier">Modifier</a><a class="btn btn-sm btn-outline-danger" href="/reservations/<?= (int) $reservation['id'] ?>/supprimer">Supprimer</a></div></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
<?php endif; ?>
<?php include __DIR__ . '/pagination.php'; ?>
