<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accueil</title>
</head>
<body>
    <main>
        <h1>Accueil</h1>
        <?php if (!empty($user_name)): ?>
            <p>Bonjour, <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?> !</p>
            <p>Role : <?= htmlspecialchars($user_role, ENT_QUOTES, 'UTF-8') ?></p>
            <form action="/logout" method="post">
                <button type="submit">Se déconnecter</button>
            </form>
        <?php else: ?>
            <p>Vous visitez le site en tant que visiteur.</p>
            <p>Role : visiteur</p>
            <p><a href="/login">Se connecter</a> ou <a href="/inscription">créer un compte</a>.</p>
        <?php endif; ?>
    </main>
</body>
</html>
