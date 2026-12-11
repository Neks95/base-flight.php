<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card"><div class="card-body p-4">
            <h1 class="h3 mb-1">Mot de passe oublié</h1>
            <p class="text-secondary mb-4">Saisissez votre adresse e-mail. Vous recevrez un lien pour réinitialiser votre mot de passe.</p>
            <?php if (!empty($message)): ?>
                <div class="alert alert-info" role="alert"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <form action="/mot-de-passe-oublie" method="post" data-loading>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label for="email" class="form-label">Adresse e-mail</label>
                    <input id="email" name="email" type="email" class="form-control" autocomplete="email" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary w-100">Envoyer le lien de réinitialisation</button>
            </form>
            <p class="mt-3 mb-0">Vous vous souvenez de votre mot de passe ? <a href="/login">Se connecter</a></p>
        </div></div>
    </div>
</div>
