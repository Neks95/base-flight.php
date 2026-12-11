<?php
$actionLabels = [
    'login_failed' => 'Échec de connexion',
    'login_success' => 'Connexion',
    'logout' => 'Déconnexion',
    'trajet_create' => 'Création trajet',
    'trajet_update' => 'Modification trajet',
    'trajet_delete' => 'Suppression trajet',
    'trajet_delete_permanent' => 'Suppression définitive trajet',
    'reservation_create' => 'Création réservation',
    'reservation_update' => 'Modification réservation',
    'reservation_delete' => 'Suppression réservation',
    'reservation_delete_permanent' => 'Suppression définitive réservation',
    'role_change' => 'Changement de rôle',
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h2 mb-1">Journal des actions</h1>
        <p class="text-secondary mb-0">Historique des actions sensibles effectuées sur l'application.</p>
    </div>
    <a class="btn btn-primary" href="/trajets">Retour aux trajets</a>
</div>
<?php include __DIR__ . '/search-form.php'; ?>
<?php if (empty($logs)): ?>
    <div class="empty-state">
        <h2 class="h5">Aucune action enregistrée</h2>
        <p class="text-secondary">Aucune action n'a encore été journalisée.</p>
    </div>
<?php else: ?>
    <div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
        <thead class="table-light"><tr>
            <th>Date</th>
            <th>Utilisateur</th>
            <th>Action</th>
            <th>Cible</th>
            <th>Détails</th>
        </tr></thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
            <tr>
                <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($log['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($log['nom_complet'] ?? 'Inconnu', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($actionLabels[$log['action']] ?? $log['action'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= empty($log['target_table']) ? '-' : htmlspecialchars($log['target_table'] . ' #' . $log['target_id'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= empty($log['details']) ? '-' : htmlspecialchars($log['details'], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
<?php endif; ?>
<?php include __DIR__ . '/pagination.php'; ?>
