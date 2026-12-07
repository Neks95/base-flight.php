<?php
$action = $reservation === null ? '/reservations' : '/reservations/' . (int) $reservation['id'] . '/modifier';
$statuts = ['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'annulee' => 'Annulée'];
?>
<a class="btn btn-link px-0 mb-3" href="/reservations">← Retour aux réservations</a>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card"><div class="card-body p-4">
            <h1 class="h3 mb-1"><?= $reservation === null ? 'Nouvelle réservation' : 'Modifier ' . htmlspecialchars($reservation['reference'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="text-secondary mb-4">Le montant est calculé automatiquement selon le tarif du trajet.</p>
            <?php if (!empty($errors['global'])): ?>
                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if (empty($trajets)): ?>
                <div class="alert alert-warning" role="alert">
                    <strong>Aucun trajet réservable.</strong> Les nouveaux trajets programmés avec des places disponibles apparaîtront ici.
                </div>
            <?php endif; ?>
            <form action="<?= $action ?>" method="post" data-loading>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label for="trajet_id" class="form-label">Trajet *</label>
                    <select id="trajet_id" name="trajet_id" class="form-select <?= isset($errors['trajet_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">Sélectionner un trajet</option>
                        <?php foreach ($trajets as $trajet): ?>
                            <option value="<?= (int) $trajet['id'] ?>" <?= (string) $input['trajet_id'] === (string) $trajet['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($trajet['ville_depart'] . ' → ' . $trajet['ville_arrivee'] . ' · ' . date('d/m/Y H:i', strtotime($trajet['date_depart'])) . ' · ' . number_format((int) $trajet['prix'], 0, ',', ' ') . ' Ar', ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['trajet_id'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['trajet_id'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                </div>

                <?php if ($reservation === null): ?>
                    <fieldset class="border rounded p-3 mb-3">
                        <legend class="float-none w-auto px-2 fs-6">Coordonnées du client</legend>
                        <div class="mb-3">
                            <label for="nom_complet" class="form-label">Nom complet *</label>
                            <input id="nom_complet" name="nom_complet" type="text" maxlength="120" class="form-control <?= isset($errors['nom_complet']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($input['nom_complet'], ENT_QUOTES, 'UTF-8') ?>" required>
                            <?php if (isset($errors['nom_complet'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['nom_complet'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Adresse e-mail *</label>
                                <input id="email" name="email" type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($input['email'], ENT_QUOTES, 'UTF-8') ?>" required>
                                <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                            </div>
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label for="telephone" class="form-label">Téléphone *</label>
                                <input id="telephone" name="telephone" type="tel" maxlength="25" class="form-control <?= isset($errors['telephone']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($input['telephone'], ENT_QUOTES, 'UTF-8') ?>" required>
                                <?php if (isset($errors['telephone'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['telephone'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                            </div>
                        </div>
                    </fieldset>
                <?php else: ?>
                    <div class="alert alert-light border">
                        <strong>Client :</strong> <?= htmlspecialchars($reservation['client_nom'], ENT_QUOTES, 'UTF-8') ?><br>
                        <small><?= htmlspecialchars($reservation['client_email'] . ' · ' . $reservation['client_telephone'], ENT_QUOTES, 'UTF-8') ?></small>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label for="nombre_places" class="form-label">Nombre de places *</label>
                        <input id="nombre_places" name="nombre_places" type="number" min="1" step="1" class="form-control <?= isset($errors['nombre_places']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($input['nombre_places'], ENT_QUOTES, 'UTF-8') ?>" required>
                        <?php if (isset($errors['nombre_places'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['nombre_places'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6 mb-4">
                        <?php if (in_array($user_role ?? '', ['gestionnaire', 'administrateur'], true)): ?>
                            <label for="statut" class="form-label">Statut *</label>
                            <select id="statut" name="statut" class="form-select <?= isset($errors['statut']) ? 'is-invalid' : '' ?>" required>
                                <?php foreach ($statuts as $valeur => $libelle): ?>
                                    <option value="<?= $valeur ?>" <?= $input['statut'] === $valeur ? 'selected' : '' ?>><?= $libelle ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['statut'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['statut'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                        <?php else: ?>
                            <span class="form-label d-block">Statut initial</span>
                            <span class="badge text-bg-warning">En attente</span>
                        <?php endif; ?>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" <?= empty($trajets) ? 'disabled' : '' ?>><?= $reservation === null ? 'Créer la réservation' : 'Enregistrer les modifications' ?></button>
            </form>
        </div></div>
    </div>
</div>
