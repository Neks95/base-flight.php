<a class="btn btn-link px-0 mb-3" href="/admin/utilisateurs">← Retour aux utilisateurs</a>
<div class="card">
    <div class="card-body">
        <h1 class="h3">Fiche utilisateur</h1>
        <dl class="row mb-0">
            <dt class="col-sm-4">Nom complet</dt><dd class="col-sm-8"><?= htmlspecialchars($utilisateur['nom_complet'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-4">Adresse e-mail</dt><dd class="col-sm-8"><?= htmlspecialchars($utilisateur['email'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-4">Téléphone</dt><dd class="col-sm-8"><?= htmlspecialchars($utilisateur['telephone'] ?? 'Non renseigné', ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-4">Rôle</dt>
            <dd class="col-sm-8">
                <form action="/admin/utilisateurs/<?= (int) $utilisateur['id'] ?>/role" method="post" class="row g-2 align-items-center">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="col-auto">
                        <select class="form-select" name="role" aria-label="Rôle de l'utilisateur">
                            <?php foreach ($roles as $code => $libelle): ?>
                                <option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" <?= $utilisateur['role'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-outline-primary">Changer le rôle</button>
                    </div>
                </form>
            </dd>
            <dt class="col-sm-4">Notifications e-mail</dt><dd class="col-sm-8"><?= !empty($utilisateur['notifications_email']) ? 'Activées' : 'Désactivées' ?></dd>
            <dt class="col-sm-4">Date d’inscription</dt><dd class="col-sm-8"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($utilisateur['inscrit_le'])), ENT_QUOTES, 'UTF-8') ?></dd>
        </dl>
    </div>
</div>
