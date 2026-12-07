<div class="mb-4">
    <h1 class="h2 mb-1">Profil et paramètres</h1>
    <p class="text-secondary mb-0">Gérez vos coordonnées, vos notifications et la sécurité de votre compte.</p>
</div>
<div class="row g-4">
    <div class="col-lg-7">
        <section class="card" aria-labelledby="profil-title">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0" id="profil-title">Informations personnelles</h2>
                    <span class="badge text-bg-light"><?= htmlspecialchars($utilisateur['role'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <?php if (!empty($errors['global'])): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <form action="/profil" method="post" data-loading>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label for="nom_complet" class="form-label">Nom complet *</label>
                        <input id="nom_complet" name="nom_complet" type="text" maxlength="120" autocomplete="name" class="form-control <?= isset($errors['nom_complet']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($input['nom_complet'], ENT_QUOTES, 'UTF-8') ?>" required>
                        <?php if (isset($errors['nom_complet'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['nom_complet'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Adresse e-mail *</label>
                        <input id="email" name="email" type="email" autocomplete="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($input['email'], ENT_QUOTES, 'UTF-8') ?>" aria-describedby="email-help" required>
                        <div id="email-help" class="form-text">Une modification de l’adresse e-mail nécessite votre mot de passe actuel.</div>
                        <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="telephone" class="form-label">Téléphone</label>
                        <input id="telephone" name="telephone" type="tel" maxlength="25" autocomplete="tel" class="form-control <?= isset($errors['telephone']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($input['telephone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <?php if (isset($errors['telephone'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['telephone'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="profile-current-password" class="form-label">Mot de passe actuel</label>
                        <input id="profile-current-password" name="mot_de_passe_actuel" type="password" autocomplete="current-password" class="form-control <?= isset($errors['mot_de_passe_actuel']) ? 'is-invalid' : '' ?>">
                        <div class="form-text">À renseigner uniquement si vous changez d’adresse e-mail.</div>
                        <?php if (isset($errors['mot_de_passe_actuel'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['mot_de_passe_actuel'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" role="switch" id="notifications_email" name="notifications_email" value="1" <?= !empty($input['notifications_email']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="notifications_email">Recevoir les notifications par e-mail</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Enregistrer le profil</button>
                </form>
            </div>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="card" id="securite" aria-labelledby="securite-title">
            <div class="card-body p-4">
                <h2 class="h5" id="securite-title">Sécurité du compte</h2>
                <p class="text-secondary small">Choisissez un mot de passe d’au moins 8 caractères.</p>
                <?php if (!empty($password_errors['global'])): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($password_errors['global'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <form action="/profil/mot-de-passe" method="post" data-loading>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label for="password-current" class="form-label">Mot de passe actuel *</label>
                        <input id="password-current" name="mot_de_passe_actuel" type="password" autocomplete="current-password" class="form-control <?= isset($password_errors['mot_de_passe_actuel']) ? 'is-invalid' : '' ?>" required>
                        <?php if (isset($password_errors['mot_de_passe_actuel'])): ?><div class="invalid-feedback"><?= htmlspecialchars($password_errors['mot_de_passe_actuel'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="nouveau_mot_de_passe" class="form-label">Nouveau mot de passe *</label>
                        <input id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" type="password" minlength="8" autocomplete="new-password" class="form-control <?= isset($password_errors['nouveau_mot_de_passe']) ? 'is-invalid' : '' ?>" required>
                        <?php if (isset($password_errors['nouveau_mot_de_passe'])): ?><div class="invalid-feedback"><?= htmlspecialchars($password_errors['nouveau_mot_de_passe'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                    <div class="mb-4">
                        <label for="confirmation_mot_de_passe" class="form-label">Confirmer le nouveau mot de passe *</label>
                        <input id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" type="password" minlength="8" autocomplete="new-password" class="form-control <?= isset($password_errors['confirmation_mot_de_passe']) ? 'is-invalid' : '' ?>" required>
                        <?php if (isset($password_errors['confirmation_mot_de_passe'])): ?><div class="invalid-feedback"><?= htmlspecialchars($password_errors['confirmation_mot_de_passe'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                    <button type="submit" class="btn btn-outline-primary">Modifier le mot de passe</button>
                </form>
            </div>
        </section>
        <div class="card mt-4"><div class="card-body">
            <h2 class="h6">Compte créé le</h2>
            <p class="text-secondary mb-0"><?= htmlspecialchars(date('d/m/Y à H:i', strtotime($utilisateur['inscrit_le'])), ENT_QUOTES, 'UTF-8') ?></p>
        </div></div>
    </div>
</div>
