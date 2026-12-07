<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Liste des utilisateurs</title>
</head>
<body>
    <main>
        <p><a href="/admin">Retour au tableau de bord</a></p>
        <h1>Liste des utilisateurs</h1>
        <p>Connecté en tant que <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?></p>

        <?php if (empty($membres)): ?>
            <p>Aucun utilisateur n'est inscrit.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($membres as $membre): ?>
                    <li>
                        <a href="/admin/utilisateurs/<?= (int) $membre['id'] ?>">
                            <?= htmlspecialchars($membre['nom_complet'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        — <?= htmlspecialchars($membre['email'], ENT_QUOTES, 'UTF-8') ?>
                        (<?= htmlspecialchars($membre['role'], ENT_QUOTES, 'UTF-8') ?>)
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form action="/logout" method="post">
            <button type="submit">Se déconnecter</button>
        </form>
    </main>
</body>
</html>
