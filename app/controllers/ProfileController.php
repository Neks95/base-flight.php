<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\UtilisateurModel;
use Flight;
use PDOException;

class ProfileController extends BaseController
{
    public function show(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        $this->renderProfile();
    }

    public function update(): void
    {
        if (!$this->requireAuth() || !$this->verifyCsrf()) {
            return;
        }

        $model = new UtilisateurModel(Flight::db());
        $userId = (int) $_SESSION['user_id'];
        $account = $model->getWithPassword($userId);
        if ($account === null) {
            ErrorController::notFound('Votre compte est introuvable.');
            return;
        }

        $request = Flight::app()->request()->data;
        $input = [
            'nom_complet' => trim((string) ($request->nom_complet ?? '')),
            'email' => strtolower(trim((string) ($request->email ?? ''))),
            'telephone' => trim((string) ($request->telephone ?? '')),
            'notifications_email' => !empty($request->notifications_email) ? 1 : 0,
        ];
        $currentPassword = (string) ($request->mot_de_passe_actuel ?? '');
        $errors = [];

        if (strlen($input['nom_complet']) < 2 || strlen($input['nom_complet']) > 120) {
            $errors['nom_complet'] = 'Le nom doit contenir entre 2 et 120 caractères.';
        }
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        } elseif ($model->emailExiste($input['email'], $userId)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
        }
        if ($input['telephone'] !== '' && !preg_match('/^[0-9+().\s-]{8,25}$/', $input['telephone'])) {
            $errors['telephone'] = 'Saisissez un numéro de téléphone valide ou laissez le champ vide.';
        }

        $emailChanged = $input['email'] !== strtolower((string) $account['email']);
        if ($emailChanged && !password_verify($currentPassword, (string) $account['password'])) {
            $errors['mot_de_passe_actuel'] = 'Le mot de passe actuel est requis pour modifier l’adresse e-mail.';
        }

        if (!empty($errors)) {
            $this->renderProfile($input, $errors);
            return;
        }

        try {
            $emailChanged = $input['email'] !== strtolower((string) $account['email']);

            if ($emailChanged) {
                // Nouvelle adresse en attente de confirmation
                $model->updateProfile($userId, [
                    'nom_complet' => $input['nom_complet'],
                    'email' => $input['email'],
                    'telephone' => $input['telephone'] !== '' ? $input['telephone'] : null,
                    'notifications_email' => $input['notifications_email'],
                ]);
                $utilisateurModel = new UtilisateurModel(Flight::db());
                $token = bin2hex(random_bytes(32));
                $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
                $utilisateurModel->setEmailVerificationToken($userId, $token, $expiresAt);

                $this->addFlash('success', 'Votre profil a été mis à jour. Un lien de vérification a été envoyé pour votre nouvelle adresse e-mail.');
                Flight::app()->redirect('/profil');
            } else {
                $model->updateProfile($userId, [
                    'nom_complet' => $input['nom_complet'],
                    'email' => $input['email'],
                    'telephone' => $input['telephone'] !== '' ? $input['telephone'] : null,
                    'notifications_email' => $input['notifications_email'],
                ]);
                $_SESSION['user_name'] = $input['nom_complet'];
                $this->addFlash('success', 'Votre profil et vos paramètres ont été enregistrés.');
                Flight::app()->redirect('/profil');
            }
        } catch (PDOException $exception) {
            $this->renderProfile($input, ['global' => 'Le profil n’a pas pu être enregistré. Veuillez réessayer.']);
        }
    }

    public function updatePassword(): void
    {
        if (!$this->requireAuth() || !$this->verifyCsrf()) {
            return;
        }

        $model = new UtilisateurModel(Flight::db());
        $userId = (int) $_SESSION['user_id'];
        $account = $model->getWithPassword($userId);
        if ($account === null) {
            ErrorController::notFound('Votre compte est introuvable.');
            return;
        }

        $request = Flight::app()->request()->data;
        $current = (string) ($request->mot_de_passe_actuel ?? '');
        $new = (string) ($request->nouveau_mot_de_passe ?? '');
        $confirmation = (string) ($request->confirmation_mot_de_passe ?? '');
        $errors = [];

        if (!password_verify($current, (string) $account['password'])) {
            $errors['mot_de_passe_actuel'] = 'Le mot de passe actuel est incorrect.';
        }
        if (strlen($new) < 8) {
            $errors['nouveau_mot_de_passe'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        } elseif (password_verify($new, (string) $account['password'])) {
            $errors['nouveau_mot_de_passe'] = 'Le nouveau mot de passe doit être différent de l’ancien.';
        }
        if ($new !== $confirmation) {
            $errors['confirmation_mot_de_passe'] = 'Les deux nouveaux mots de passe ne correspondent pas.';
        }

        if (!empty($errors)) {
            $this->renderProfile(null, [], $errors);
            return;
        }

        try {
            $model->resetPassword($userId, $new);
            session_regenerate_id(true);
            $this->addFlash('success', 'Votre mot de passe a été modifié avec succès.');
            Flight::app()->redirect('/profil#securite');
        } catch (PDOException $exception) {
            $this->renderProfile(null, [], ['global' => 'Le mot de passe n’a pas pu être modifié. Veuillez réessayer.']);
        }
    }

    private function renderProfile(?array $input = null, array $errors = [], array $passwordErrors = []): void
    {
        $model = new UtilisateurModel(Flight::db());
        $utilisateur = $model->getById((int) $_SESSION['user_id']);
        if ($utilisateur === null) {
            ErrorController::notFound('Votre compte est introuvable.');
            return;
        }

        $this->render('profil', [
            'page_title' => 'Profil et paramètres',
            'utilisateur' => $utilisateur,
            'input' => $input ?? $utilisateur,
            'errors' => $errors,
            'password_errors' => $passwordErrors,
        ]);
    }
}
