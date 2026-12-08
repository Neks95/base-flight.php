<?php
$action = $trajet_id === null ? '/trajets' : '/trajets/' . $trajet_id . '/modifier';
$statuts = ['programme' => 'Programmé', 'en_cours' => 'En cours', 'termine' => 'Terminé', 'annule' => 'Annulé'];
?>
<a class="btn btn-link px-0 mb-3" href="<?= $trajet_id === null ? '/trajets' : '/trajets/' . $trajet_id ?>">← Annuler</a>
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card"><div class="card-body p-4">
            <h1 class="h3 mb-1"><?= $trajet_id === null ? 'Nouveau trajet' : 'Modifier le trajet' ?></h1>
            <p class="text-secondary mb-4">Les champs marqués d’un astérisque (*) sont obligatoires.</p>
            <?php if (!empty($errors['global'])): ?>
                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <form action="<?= $action ?>" method="post" data-loading>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="ville_depart_id" class="form-label">Ville de départ *</label>
                        <select id="ville_depart_id" name="ville_depart_id" class="form-select <?= isset($errors['ville_depart_id']) ? 'is-invalid' : '' ?>" required autofocus>
                            <option value="">Sélectionner une ville</option>
                            <?php foreach ($villes as $ville): ?><option value="<?= (int) $ville['id'] ?>" <?= (string) ($trajet['ville_depart_id'] ?? '') === (string) $ville['id'] ? 'selected' : '' ?>><?= htmlspecialchars($ville['nom'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['ville_depart_id'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['ville_depart_id'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="ville_arrivee_id" class="form-label">Ville d’arrivée *</label>
                        <select id="ville_arrivee_id" name="ville_arrivee_id" class="form-select <?= isset($errors['ville_arrivee_id']) || isset($errors['ville_arrivee']) ? 'is-invalid' : '' ?>" required>
                            <option value="">Sélectionner une ville</option>
                            <?php foreach ($villes as $ville): ?><option value="<?= (int) $ville['id'] ?>" <?= (string) ($trajet['ville_arrivee_id'] ?? '') === (string) $ville['id'] ? 'selected' : '' ?>><?= htmlspecialchars($ville['nom'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['ville_arrivee_id'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['ville_arrivee_id'], ENT_QUOTES, 'UTF-8') ?></div><?php elseif (isset($errors['ville_arrivee'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="date_depart" class="form-label">Date et heure de départ *</label>
                        <input id="date_depart" name="date_depart" type="datetime-local" class="form-control <?= isset($errors['date_depart']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($trajet['date_depart'], ENT_QUOTES, 'UTF-8') ?>" required>
                        <?php if (isset($errors['date_depart'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['date_depart'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="prix" class="form-label">Tarif par place (Ariary) *</label>
                        <input id="prix" name="prix" type="number" min="0" step="1" class="form-control <?= isset($errors['prix']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars((string) $trajet['prix'], ENT_QUOTES, 'UTF-8') ?>" required>
                        <?php if (isset($errors['prix'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['prix'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="vehicule_id" class="form-label">Véhicule *</label>
                        <select id="vehicule_id" name="vehicule_id" class="form-select <?= isset($errors['vehicule_id']) ? 'is-invalid' : '' ?>" required>
                            <option value="">Sélectionner un véhicule</option>
                            <?php foreach ($vehicules as $vehicule): ?>
                                <option value="<?= (int) $vehicule['id'] ?>" <?= (string) $trajet['vehicule_id'] === (string) $vehicule['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($vehicule['immatriculation'] . ' · ' . $vehicule['marque'] . ' ' . $vehicule['modele'] . ' · ' . $vehicule['nombre_places'] . ' places', ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['vehicule_id'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['vehicule_id'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="chauffeur_id" class="form-label">Chauffeur *</label>
                        <select id="chauffeur_id" name="chauffeur_id" class="form-select <?= isset($errors['chauffeur_id']) ? 'is-invalid' : '' ?>" required>
                            <option value="">Sélectionner un chauffeur</option>
                            <?php foreach ($chauffeurs as $chauffeur): ?>
                                <option value="<?= (int) $chauffeur['id'] ?>" <?= (string) $trajet['chauffeur_id'] === (string) $chauffeur['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($chauffeur['nom_complet'] . ' · ' . $chauffeur['numero_permis'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['chauffeur_id'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['chauffeur_id'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="statut" class="form-label">Statut *</label>
                    <select id="statut" name="statut" class="form-select <?= isset($errors['statut']) ? 'is-invalid' : '' ?>" required>
                        <?php foreach ($statuts as $valeur => $libelle): ?>
                            <option value="<?= $valeur ?>" <?= $trajet['statut'] === $valeur ? 'selected' : '' ?>><?= $libelle ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['statut'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['statut'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                </div>
                <div class="mb-4">
                    <label for="notes" class="form-label">Notes complémentaires</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="500" class="form-control <?= isset($errors['notes']) ? 'is-invalid' : '' ?>"><?= htmlspecialchars($trajet['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    <?php if (isset($errors['notes'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['notes'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary"><?= $trajet_id === null ? 'Créer le trajet' : 'Enregistrer les modifications' ?></button>
            </form>
        </div></div>
    </div>
</div>
