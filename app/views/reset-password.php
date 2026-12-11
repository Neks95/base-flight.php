<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card"><div class="card-body p-4">
            <h1 class="h3 mb-1">Nouveau mot de passe</h1>
            <p class="text-secondary mb-4">Choisissez un nouveau mot de passe pour votre compte.</p>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <form action="/mot-de-passe-oublie/<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>" method="post" data-loading>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label for="password" class="form-label">Nouveau mot de passe</label>
                    <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" class="form-control" required autofocus>
                    <div class="form-text">8 caractères minimum.</div>
                </div>
                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">Confirmer le nouveau mot de passe</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Réinitialiser le mot de passe</button>
            </form>
            <p class="mt-3 mb-0">Vous vous souvenez de votre mot de passe ? <a href="/login">Se connecter</a></p>
        </div></div>
    </div>
</div>
