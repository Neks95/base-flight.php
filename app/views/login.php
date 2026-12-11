<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card">
            <div class="card-body p-4">
                <h1 class="h3 mb-2">Connexion</h1>
                <p class="text-secondary">Accédez à la gestion des trajets et des réservations.</p>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <form action="/login" method="post" data-loading>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label for="email" class="form-label">Adresse e-mail</label>
                        <input id="email" name="email" type="email" class="form-control" autocomplete="email" value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Mot de passe</label>
                        <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Se connecter</button>
                </form>
                <hr>
                <p class="mb-1">Pas encore de compte ? <a href="/inscription">S’inscrire</a></p>
                <p class="mb-1">Mot de passe oublié ? <a href="/mot-de-passe-oublie">Réinitialiser</a></p>
                <p class="mb-0"><a href="/trajets">Consulter les trajets sans compte</a></p>
            </div>
        </div>
    </div>
</div>
