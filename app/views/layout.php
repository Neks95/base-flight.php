<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Gestion simple des trajets et réservations de taxi-brousse.">
    <title><?= htmlspecialchars(($page_title ?? 'Accueil') . ' · TaxiBrousse', ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="d-flex flex-column min-vh-100">
<a class="visually-hidden-focusable" href="#contenu">Aller au contenu</a>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary" aria-label="Navigation principale">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/trajets">TaxiBrousse</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navigation" aria-controls="navigation" aria-expanded="false" aria-label="Afficher le menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navigation">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="/trajets">Trajets</a></li>
                <?php if (!empty($user_name)): ?>
                    <li class="nav-item"><a class="nav-link" href="/reservations">Réservations</a></li>
                    <li class="nav-item"><a class="nav-link" href="/clients">Clients</a></li>
                <?php endif; ?>
                <?php if (in_array($user_role ?? '', ['gestionnaire', 'administrateur'], true)): ?>
                    <li class="nav-item"><a class="nav-link" href="/tableau-de-bord">Tableau de bord</a></li>
                <?php endif; ?>
                <?php if (($user_role ?? '') === 'administrateur'): ?>
                    <li class="nav-item"><a class="nav-link" href="/admin/utilisateurs">Utilisateurs</a></li>
                    <li class="nav-item"><a class="nav-link" href="/admin/journal">Journal</a></li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-lg-center gap-2 flex-column flex-lg-row align-items-stretch">
                <?php if (!empty($user_name)): ?>
                    <span class="navbar-text text-white small">
                        <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?>
                        <span class="badge text-bg-light"><?= htmlspecialchars($user_role ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                    </span>
                    <a class="btn btn-outline-light btn-sm" href="/profil">Mon profil</a>
                    <form action="/logout" method="post" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn btn-outline-light btn-sm w-100">Se déconnecter</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-outline-light btn-sm" href="/login">Connexion</a>
                    <a class="btn btn-light btn-sm" href="/inscription">Inscription</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main id="contenu" class="container py-4 flex-grow-1">
    <?php include __DIR__ . '/fil-ariane.php'; ?>
    <?php foreach (($flash ?? []) as $notification): ?>
        <div class="alert alert-<?= htmlspecialchars($notification['type'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($notification['message'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
<footer class="border-top py-3 bg-white">
    <div class="container small text-secondary">TaxiBrousse · Gestion des trajets interurbains</div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="/assets/app.js"></script>
</body>
</html>
