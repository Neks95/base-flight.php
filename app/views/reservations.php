<?php
$statuts = [
    'en_attente' => ['En attente', 'text-bg-warning'],
    'confirmee' => ['Confirmée', 'text-bg-success'],
    'terminee' => ['Terminée', 'text-bg-secondary'],
    'annulee' => ['Annulée', 'text-bg-danger'],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div><h1 class="h2 mb-1">Réservations</h1><p class="text-secondary mb-0">Suivez les réservations et toutes leurs lignes de trajets.</p></div>
    <a class="btn btn-primary" href="/reservations/nouvelle">Nouvelle réservation</a>
</div>
<?php include __DIR__ . '/search-form.php'; ?>
<?php if (empty($reservations)): ?>
    <div class="empty-state"><h2 class="h5">Aucune réservation</h2><p class="text-secondary">Aucun résultat ne correspond à votre recherche.</p><a class="btn btn-primary" href="/reservations/nouvelle">Créer une réservation</a></div>
<?php else: ?>
    <div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
        <thead class="table-light"><tr><?php foreach (['reference' => 'Référence', 'itineraires' => 'Itinéraires', 'client' => 'Client', 'nombre_trajets' => 'Lignes / places', 'montant' => 'Montant', 'statut' => 'Statut'] as $sort_key => $sort_label): include __DIR__ . '/sort-header.php'; endforeach; ?><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($reservations as $reservation): ?>
            <?php
            $statut = $statuts[$reservation['statut']] ?? [$reservation['statut_libelle'], 'text-bg-secondary'];
            $canModify = in_array($user_role ?? '', ['gestionnaire', 'administrateur'], true)
                || ((int) $reservation['cree_par_utilisateur_id'] === (int) ($_SESSION['user_id'] ?? 0) && $reservation['statut'] === 'en_attente');
            ?>
            <tr>
                <td><a class="fw-semibold" href="/reservations/<?= (int) $reservation['id'] ?>"><?= htmlspecialchars($reservation['reference'], ENT_QUOTES, 'UTF-8') ?></a><br><small class="text-secondary"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($reservation['reserve_le'])), ENT_QUOTES, 'UTF-8') ?></small></td>
                <td><?= htmlspecialchars($reservation['itineraires'] ?: 'Aucun trajet', ENT_QUOTES, 'UTF-8') ?><?php if ($reservation['premiere_date']): ?><br><small class="text-secondary">Premier départ : <?= htmlspecialchars(date('d/m/Y H:i', strtotime($reservation['premiere_date'])), ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?></td>
                <td><?= htmlspecialchars($reservation['client_nom'], ENT_QUOTES, 'UTF-8') ?><br><small class="text-secondary"><?= htmlspecialchars($reservation['client_telephone'], ENT_QUOTES, 'UTF-8') ?></small></td>
                <td><?= (int) $reservation['nombre_trajets'] ?> / <?= (int) $reservation['nombre_places'] ?></td>
                <td class="price"><?= number_format((int) $reservation['montant_total'], 0, ',', ' ') ?> Ar</td>
                <td><span class="badge <?= $statut[1] ?>"><?= htmlspecialchars($statut[0], ENT_QUOTES, 'UTF-8') ?></span></td>
                <td><div class="d-flex gap-1"><a class="btn btn-sm btn-outline-secondary" href="/reservations/<?= (int) $reservation['id'] ?>">Détails</a><?php if ($canModify): ?><a class="btn btn-sm btn-outline-primary" href="/reservations/<?= (int) $reservation['id'] ?>/modifier">Modifier</a><a class="btn btn-sm btn-outline-danger" href="/reservations/<?= (int) $reservation['id'] ?>/supprimer">Supprimer</a><?php endif; ?></div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
<?php endif; ?>
<?php include __DIR__ . '/pagination.php'; ?>
