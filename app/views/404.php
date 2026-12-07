<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 - Page introuvable</title>
</head>
<body>
    <main>
        <h1>404 - Page introuvable</h1>
        <p><?= htmlspecialchars($message ?? 'La page demandee est introuvable.', ENT_QUOTES, 'UTF-8') ?></p>
        <p><a href="/livres">Retour a la liste des livres</a></p>
        <p><a href="/">Retour a l'accueil</a></p>
    </main>
</body>
</html>
