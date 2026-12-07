<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fiche utilisateur</title>
</head>
<body>
    <main>
        <p><a href="/admin/utilisateurs">Retour à la liste des utilisateurs</a></p>
        <h1>Fiche utilisateur</h1>
        <dl>
            <dt>Nom complet</dt>
            <dd><?= htmlspecialchars($membre['nom_complet'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Adresse e-mail</dt>
            <dd><?= htmlspecialchars($membre['email'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Téléphone</dt>
            <dd><?= htmlspecialchars($membre['telephone'] ?? 'Non renseigné', ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Rôle</dt>
            <dd><?= htmlspecialchars($membre['role'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Date d'inscription</dt>
            <dd><?= htmlspecialchars($membre['inscrit_le'], ENT_QUOTES, 'UTF-8') ?></dd>
        </dl>
        <form action="/logout" method="post">
            <button type="submit">Se déconnecter</button>
        </form>
    </main>
</body>
</html>
