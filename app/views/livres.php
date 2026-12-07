<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Liste des livres</title>
</head>
<body>
    <main>
        <header>
            <h1>Liste des livres</h1>
            <?php if (!empty($user_name)): ?>
                <p>Connecté en tant que <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?></p>
                <?php if (($user_role ?? '') === 'administrateur'): ?>
                    <p><a href="/admin">Retour au tableau de bord</a></p>
                <?php endif; ?>
                <form action="/logout" method="post">
                    <button type="submit">Se déconnecter</button>
                </form>
            <?php else: ?>
                <p><a href="/">Se connecter</a> | <a href="/inscription">S'inscrire</a></p>
            <?php endif; ?>
        </header>

        <?php if (empty($livres)): ?>
            <p>Aucun livre n'est disponible pour le moment.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($livres as $livre): ?>
                    <li>
                        <a href="/livres/<?= (int) $livre['id'] ?>">
                            <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        — <?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
</body>
</html>
