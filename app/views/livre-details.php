<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body>
    <main>
        <p><a href="/livres">Retour à la liste des livres</a></p>
        <?php if (($user_role ?? '') === 'administrateur'): ?>
            <p><a href="/admin">Retour au tableau de bord</a></p>
        <?php endif; ?>
        <h1><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></h1>
        <dl>
            <dt>Auteur</dt>
            <dd><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>ISBN</dt>
            <dd><?= htmlspecialchars($livre['isbn'] ?? 'Non renseigné', ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Exemplaires totaux</dt>
            <dd><?= (int) $livre['exemplaires_totaux'] ?></dd>
            <dt>Exemplaires disponibles</dt>
            <dd><?= (int) $livre['exemplaires_disponibles'] ?></dd>
            <dt>Ajouté le</dt>
            <dd><?= htmlspecialchars($livre['cree_le'], ENT_QUOTES, 'UTF-8') ?></dd>
        </dl>
        <?php if (!empty($user_name)): ?>
            <p>Connecté en tant que <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?></p>
            <form action="/logout" method="post">
                <button type="submit">Se déconnecter</button>
            </form>
        <?php else: ?>
            <p><a href="/">Se connecter</a> | <a href="/inscription">S'inscrire</a></p>
        <?php endif; ?>
    </main>
</body>
</html>
