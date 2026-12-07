<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription</title>
</head>
<body>
    <main>
        <h1>Créer un compte</h1>
        <?php if (!empty($error)): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form action="/inscription" method="post">
            <p>
                <label for="nom_complet">Nom complet</label><br>
                <input id="nom_complet" name="nom_complet" type="text" autocomplete="name" required>
            </p>
            <p>
                <label for="email">Adresse e-mail</label><br>
                <input id="email" name="email" type="email" autocomplete="email" required>
            </p>
            <p>
                <label for="telephone">Téléphone (facultatif)</label><br>
                <input id="telephone" name="telephone" type="tel" autocomplete="tel">
            </p>
            <p>
                <label for="password">Mot de passe (8 caractères minimum)</label><br>
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
            </p>
            <p>
                <label for="password_confirmation">Confirmer le mot de passe</label><br>
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>
            </p>
            <button type="submit">S’inscrire</button>
        </form>
        <p>Déjà inscrit ? <a href="/login">Se connecter</a></p>
    </main>
</body>
</html>
