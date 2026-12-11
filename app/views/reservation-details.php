<?php
$statuts = ['en_attente' => 'warning', 'confirmee' => 'success', 'terminee' => 'secondary', 'annulee' => 'danger'];
$classe = $statuts[$reservation['statut']] ?? 'secondary';
?>
<a class="btn btn-link px-0 mb-3" href="/reservations">← Retour aux réservations</a>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
    <div><h1 class="h2 mb-1"><?= htmlspecialchars($reservation['reference'], ENT_QUOTES, 'UTF-8') ?></h1><p class="text-secondary mb-0">Créée le <?= htmlspecialchars(date('d/m/Y à H:i', strtotime($reservation['reserve_le'])), ENT_QUOTES, 'UTF-8') ?> par <?= htmlspecialchars($reservation['createur_nom'], ENT_QUOTES, 'UTF-8') ?></p></div>
    <span class="badge text-bg-<?= $classe ?> fs-6"><?= htmlspecialchars($reservation['statut_libelle'], ENT_QUOTES, 'UTF-8') ?></span>
</div>
<div class="card mb-4"><div class="card-body"><dl class="row mb-0">
    <dt class="col-sm-3">Client</dt><dd class="col-sm-9"><?= htmlspecialchars($reservation['client_nom'], ENT_QUOTES, 'UTF-8') ?></dd>
    <dt class="col-sm-3">Contact</dt><dd class="col-sm-9"><?= htmlspecialchars($reservation['client_email'] . ' · ' . $reservation['client_telephone'], ENT_QUOTES, 'UTF-8') ?></dd>
    <dt class="col-sm-3">Nombre de lignes</dt><dd class="col-sm-9"><?= count($lignes) ?></dd>
    <dt class="col-sm-3">Montant total</dt><dd class="col-sm-9 price"><?= number_format((int) $reservation['montant_total'], 0, ',', ' ') ?> Ar</dd>
</dl></div></div>
<h2 class="h4">Lignes de réservation</h2>
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead class="table-light"><tr><th>Trajet</th><th>Catégorie / véhicule</th><th>Places</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead>
    <tbody>
    <?php foreach ($lignes as $ligne): ?>
        <tr>
            <td><?= htmlspecialchars($ligne['ville_depart'] . ' → ' . $ligne['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?><br><small class="text-secondary"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($ligne['date_depart'])), ENT_QUOTES, 'UTF-8') ?></small></td>
            <td><?= htmlspecialchars($ligne['categorie_libelle'] . ' · ' . $ligne['immatriculation'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= (int) $ligne['nombre_places'] ?></td>
            <td><?= number_format((int) $ligne['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
            <td class="price"><?= number_format((int) $ligne['nombre_places'] * (int) $ligne['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<h2 class="h4 mt-4">Historique des statuts</h2>
<?php if (empty($historique_statuts)): ?>
    <p class="text-secondary">Aucun changement de statut enregistré.</p>
<?php else: ?>
    <ol class="list-group list-group-numbered mb-4">
        <?php foreach ($historique_statuts as $changement): ?>
            <li class="list-group-item">
                <strong><?= htmlspecialchars($changement['ancien_statut_libelle'], ENT_QUOTES, 'UTF-8') ?></strong>
                → <strong><?= htmlspecialchars($changement['nouveau_statut_libelle'], ENT_QUOTES, 'UTF-8') ?></strong>
                <div class="small text-secondary">
                    <?= htmlspecialchars(date('d/m/Y à H:i', strtotime($changement['change_le'])), ENT_QUOTES, 'UTF-8') ?>
                    · par <?= htmlspecialchars($changement['utilisateur_nom'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>
<?php if ($can_modify): ?>
    <div class="mt-4 d-flex gap-2"><a class="btn btn-primary" href="/reservations/<?= (int) $reservation['id'] ?>/modifier">Modifier</a><a class="btn btn-outline-danger" href="/reservations/<?= (int) $reservation['id'] ?>/supprimer">Supprimer</a></div>
<?php endif; ?>
