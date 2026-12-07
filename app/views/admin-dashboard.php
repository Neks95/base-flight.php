<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tableau de bord</title>
</head>
<body>
    <main>
        <h1>Tableau de bord administrateur</h1>
        <p>Bonjour, <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?>.</p>
        <nav>
            <ul>
                <li><a href="/livres">Voir la liste des livres</a></li>
                <li><a href="/admin/utilisateurs">Voir la liste des utilisateurs</a></li>
            </ul>
        </nav>
        <form action="/logout" method="post">
            <button type="submit">Se déconnecter</button>
        </form>
    </main>
</body>
</html>
