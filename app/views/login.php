<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion</title>
</head>
<body>
    <main>
        <h1>Connexion</h1>
        <?php if (!empty($error)): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form action="/login" method="post">
            <p>
                <label for="email">Adresse e-mail</label><br>
                <input id="email" name="email" type="email" autocomplete="email" required>
            </p>
            <p>
                <label for="password">Mot de passe</label><br>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </p>
            <button type="submit">Se connecter</button>
        </form>
        <p><a href="/inscription">S'inscrire</a></p>
        <p><a href="/visiter">Visiter sans compte</a></p>
    </main>
</body>
</html>
