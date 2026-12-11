<?php
$action = $reservation === null ? '/reservations' : '/reservations/' . (int) $reservation['id'] . '/modifier';
$renderLine = function ($index, array $line) use ($trajets, $errors): void {
    $tripError = $errors['lignes'][$index]['trajet_id'] ?? null;
    $placesError = $errors['lignes'][$index]['nombre_places'] ?? null;
    ?>
    <div class="row border rounded p-3 mb-3 mx-0 reservation-line" data-line-row data-index="<?= htmlspecialchars((string) $index, ENT_QUOTES, 'UTF-8') ?>">
        <div class="col-lg-7 mb-3 mb-lg-0">
            <label class="form-label" for="trajet_<?= $index ?>">Trajet</label>
            <select id="trajet_<?= $index ?>" name="lignes[<?= $index ?>][trajet_id]" class="form-select <?= $tripError ? 'is-invalid' : '' ?>">
                <option value="">Ligne non utilisee</option>
                <?php foreach ($trajets as $trajet): ?>
                    <option value="<?= (int) $trajet['id'] ?>" <?= (string) ($line['trajet_id'] ?? '') === (string) $trajet['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($trajet['ville_depart'] . ' → ' . $trajet['ville_arrivee'] . ' · ' . date('d/m/Y H:i', strtotime($trajet['date_depart'])) . ' · ' . $trajet['categorie_libelle'] . ' · ' . number_format((int) $trajet['prix'], 0, ',', ' ') . ' Ar · ' . $trajet['places_disponibles'] . ' place(s)', ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($tripError): ?><div class="invalid-feedback"><?= htmlspecialchars($tripError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        </div>
        <div class="col-lg-3">
            <label class="form-label" for="places_<?= $index ?>">Places</label>
            <input id="places_<?= $index ?>" name="lignes[<?= $index ?>][nombre_places]" type="number" min="1" step="1" class="form-control <?= $placesError ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars((string) ($line['nombre_places'] ?? '1'), ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($placesError): ?><div class="invalid-feedback"><?= htmlspecialchars($placesError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        </div>
        <div class="col-lg-2 d-flex align-items-end">
            <button type="button" class="btn btn-outline-danger w-100" data-remove-line aria-label="Retirer cette ligne">Retirer</button>
        </div>
    </div>
    <?php
};
?>
<a class="btn btn-link px-0 mb-3" href="/reservations">← Retour aux réservations</a>
<div class="card"><div class="card-body p-4">
    <h1 class="h3 mb-1"><?= $reservation === null ? 'Nouvelle réservation' : 'Modifier ' . htmlspecialchars($reservation['reference'], ENT_QUOTES, 'UTF-8') ?></h1>
    <p class="text-secondary mb-4">Ajoutez une ou plusieurs lignes. Le prix unitaire et le total sont recalculés côté serveur.</p>
    <?php if (!empty($errors['global'])): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if (empty($trajets)): ?><div class="alert alert-warning" role="alert">Aucun trajet réservable avec des places disponibles.</div><?php endif; ?>
    <form action="<?= $action ?>" method="post" data-loading>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($reservation === null): ?>
            <fieldset class="border rounded p-3 mb-4">
                <legend class="float-none w-auto px-2 fs-6">Coordonnées du client</legend>
                <div class="mb-3">
                    <label for="nom_complet" class="form-label">Nom complet *</label>
                    <input id="nom_complet" name="nom_complet" type="text" maxlength="120" class="form-control <?= isset($errors['nom_complet']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($input['nom_complet'], ENT_QUOTES, 'UTF-8') ?>" required>
                    <?php if (isset($errors['nom_complet'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['nom_complet'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label for="email" class="form-label">Adresse e-mail *</label><input id="email" name="email" type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($input['email'], ENT_QUOTES, 'UTF-8') ?>" required><?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?></div>
                    <div class="col-md-6 mb-3"><label for="telephone" class="form-label">Téléphone *</label><input id="telephone" name="telephone" type="tel" maxlength="25" class="form-control <?= isset($errors['telephone']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($input['telephone'], ENT_QUOTES, 'UTF-8') ?>" required><?php if (isset($errors['telephone'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['telephone'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?></div>
                </div>
            </fieldset>
        <?php else: ?>
            <div class="alert alert-light border"><strong>Client :</strong> <?= htmlspecialchars($reservation['client_nom'] . ' · ' . $reservation['client_email'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <h2 class="h5">Lignes de réservation</h2>
        <div id="reservation-lines" data-reservation-lines>
            <?php foreach (($input['lignes'] ?? []) as $index => $line): ?>
                <?php $renderLine($index, $line); ?>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-outline-secondary mb-4" data-add-line>Ajouter une ligne</button>

        <div class="mb-4">
            <?php if (in_array($user_role ?? '', ['gestionnaire', 'administrateur'], true)): ?>
                <label for="statut" class="form-label">Statut</label>
                <?php $statutVerrouille = $reservation !== null && in_array($reservation['statut'], ['terminee', 'annulee'], true); ?>
                <?php if ($statutVerrouille): ?><input type="hidden" name="statut" value="<?= htmlspecialchars($input['statut'], ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                <select id="statut" name="statut" class="form-select <?= isset($errors['statut']) ? 'is-invalid' : '' ?>" <?= $statutVerrouille ? 'disabled aria-describedby="statut-aide"' : '' ?>>
                    <?php foreach ($statuts_disponibles as $code => $libelle): ?><option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" <?= $input['statut'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                </select>
                <?php if ($statutVerrouille): ?><div id="statut-aide" class="form-text">Ce statut est définitif et ne peut plus être modifié.</div><?php endif; ?>
                <?php if (isset($errors['statut'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['statut'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php else: ?>
                <span class="form-label d-block">Statut</span><span class="badge text-bg-warning">En attente</span>
            <?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary" <?= empty($trajets) ? 'disabled' : '' ?>><?= $reservation === null ? 'Créer la réservation' : 'Enregistrer les modifications' ?></button>
    </form>
</div></div>
<template id="reservation-line-template"><?php $renderLine('__INDEX__', ['trajet_id' => '', 'nombre_places' => '1']); ?></template>
