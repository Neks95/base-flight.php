<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h2 mb-1">Clients</h1>
        <p class="text-secondary mb-0">Coordonnées enregistrées lors des réservations.</p>
    </div>
    <a class="btn btn-primary" href="/reservations/nouvelle">Nouvelle réservation</a>
</div>
<?php include __DIR__ . '/search-form.php'; ?>
<?php if (empty($clients)): ?>
    <div class="empty-state">
        <h2 class="h5">Aucun client</h2>
        <p class="text-secondary mb-0">Les clients sont ajoutés automatiquement lors d’une réservation.</p>
    </div>
<?php else: ?>
    <div class="card"><div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><?php foreach (['nom' => 'Nom', 'email' => 'E-mail', 'telephone' => 'Téléphone', 'reservations' => 'Réservations', 'derniere_reservation' => 'Dernière réservation'] as $sort_key => $sort_label): include __DIR__ . '/sort-header.php'; endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($client['nom_complet'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><a href="mailto:<?= htmlspecialchars($client['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client['email'], ENT_QUOTES, 'UTF-8') ?></a></td>
                    <td><?= htmlspecialchars($client['telephone'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) $client['nombre_reservations'] ?></td>
                    <td><?= $client['derniere_reservation'] !== null ? htmlspecialchars(date('d/m/Y H:i', strtotime($client['derniere_reservation'])), ENT_QUOTES, 'UTF-8') : '—' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
<?php endif; ?>
<?php include __DIR__ . '/pagination.php'; ?>
