<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Visiter la bibliothèque</title>
</head>
<body>
    <main>
        <h1>Bibliothèque</h1>
        <p>Vous visitez le site sans compte.</p>
        <p><a href="/">Retour à la connexion</a> | <a href="/inscription">Créer un compte</a></p>

        <h2>Liste des livres</h2>
        <?php if (empty($livres)): ?>
            <p>Aucun livre n'est disponible pour le moment.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($livres as $livre): ?>
                    <li>
                        <strong><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></strong>
                        — <?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?>
                        <?php if (!empty($livre['isbn'])): ?>
                            (ISBN : <?= htmlspecialchars($livre['isbn'], ENT_QUOTES, 'UTF-8') ?>)
                        <?php endif; ?>
                        — exemplaires disponibles : <?= (int) $livre['exemplaires_disponibles'] ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
</body>
</html>
