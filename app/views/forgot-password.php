<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card"><div class="card-body p-4">
            <h1 class="h3 mb-1">Mot de passe oublié</h1>
            <p class="text-secondary mb-4">Saisissez votre adresse e-mail. Vous recevrez un lien pour réinitialiser votre mot de passe.</p>
            <?php if (!empty($message)): ?>
                <div class="alert alert-info" role="alert"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if (!empty($resetLink)): ?>
                <div class="alert alert-success" role="alert">
                    <h5 class="alert-heading">Lien de réinitialisation</h5>
                    <p class="mb-2">Cliquez sur le lien ci-dessous pour réinitialiser votre mot de passe :</p>
                    <div class="input-group mb-3">
                        <input type="text" class="form-control" value="<?= htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8') ?>" readonly>
                        <button class="btn btn-outline-secondary" type="button" onclick="this.previousElementSibling.select(); document.execCommand('copy');">Copier</button>
                    </div>
                    <small class="text-muted">Ce lien est valable pendant 1 heure.</small>
                </div>
            <?php endif; ?>
            <form action="/mot-de-passe-oublie" method="post" data-loading>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label for="email" class="form-label">Adresse e-mail</label>
                    <input id="email" name="email" type="email" class="form-control" autocomplete="email" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary w-100">Envoyer le lien de réinitialisation</button>
            </form>
            <hr>
            <p class="mb-1">Pas encore de compte ? <a href="/inscription">S’inscrire</a></p>
            <p class="mb-0"><a href="/trajets">Consulter les trajets sans compte</a></p>
        </div></div>
    </div>
</div>
