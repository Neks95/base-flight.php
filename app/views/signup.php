<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card">
            <div class="card-body p-4">
                <h1 class="h3 mb-4">Créer un compte employé</h1>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <form action="/inscription" method="post" data-loading>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label for="nom_complet" class="form-label">Nom complet</label>
                        <input id="nom_complet" name="nom_complet" type="text" class="form-control" autocomplete="name" value="<?= htmlspecialchars($old['nom_complet'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Adresse e-mail</label>
                        <input id="email" name="email" type="email" class="form-control" autocomplete="email" value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="telephone" class="form-label">Téléphone <span class="text-secondary">(facultatif)</span></label>
                        <input id="telephone" name="telephone" type="tel" class="form-control" autocomplete="tel" value="<?= htmlspecialchars($old['telephone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Mot de passe</label>
                            <input id="password" name="password" type="password" class="form-control" minlength="8" autocomplete="new-password" aria-describedby="password-help" required>
                            <div id="password-help" class="form-text">8 caractères minimum.</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="password_confirmation" class="form-label">Confirmation</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" minlength="8" autocomplete="new-password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Créer mon compte</button>
                </form>
                <?php if (!empty($verificationLink)): ?>
                    <div class="alert alert-success mt-4" role="alert">
                        <h5 class="alert-heading">Vérifiez votre adresse e-mail</h5>
                        <p class="mb-2">Un lien de confirmation a été envoyé pour <?= htmlspecialchars($verificationEmail, ENT_QUOTES, 'UTF-8') ?>.</p>
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" value="<?= htmlspecialchars($verificationLink, ENT_QUOTES, 'UTF-8') ?>" readonly>
                            <button class="btn btn-outline-secondary" type="button" onclick="this.previousElementSibling.select(); document.execCommand('copy');">Copier le lien</button>
                        </div>
                        <small class="text-muted">Ce lien est valable pendant 1 heure.</small>
                    </div>
                <?php endif; ?>
                <p class="mt-3 mb-0">Déjà inscrit ? <a href="/login">Se connecter</a></p>
            </div>
        </div>
    </div>
</div>
