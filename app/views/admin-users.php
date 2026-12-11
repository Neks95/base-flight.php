<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h2 mb-1">Utilisateurs</h1>
        <p class="text-secondary mb-0">Comptes autorisés à utiliser l’application.</p>
    </div>
    <a class="btn btn-outline-primary" href="/admin/journal">Journal des actions</a>
</div>
<?php include __DIR__ . '/search-form.php'; ?>
<?php if (empty($utilisateurs)): ?>
    <div class="empty-state"><p class="mb-0">Aucun utilisateur inscrit.</p></div>
<?php else: ?>
    <div class="card"><div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><?php foreach (['nom' => 'Nom', 'email' => 'E-mail', 'telephone' => 'Téléphone', 'role' => 'Rôle'] as $sort_key => $sort_label): include __DIR__ . '/sort-header.php'; endforeach; ?><th><span class="visually-hidden">Action</span></th></tr></thead>
            <tbody>
            <?php foreach ($utilisateurs as $utilisateur): ?>
                <tr>
                    <td><?= htmlspecialchars($utilisateur['nom_complet'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($utilisateur['email'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($utilisateur['telephone'] ?? 'Non renseigné', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><span class="badge text-bg-light"><?= htmlspecialchars($utilisateur['role'], ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td><a class="btn btn-sm btn-outline-primary" href="/admin/utilisateurs/<?= (int) $utilisateur['id'] ?>">Détails</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
<?php endif; ?>
<?php include __DIR__ . '/pagination.php'; ?>
