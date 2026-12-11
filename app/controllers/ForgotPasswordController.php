<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\UtilisateurModel;
use Flight;

class ForgotPasswordController extends BaseController
{
    public function showRequestForm(): void
    {
        $this->render('forgot-password', ['page_title' => 'Mot de passe oublié']);
    }

    public function requestReset(): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $app = Flight::app();
        $data = $app->request()->data;
        $email = trim((string) ($data->email ?? ''));

        // Message identique quel que soit le résultat, pour éviter l'énumération de comptes.
        $message = 'Si cette adresse e-mail existe, un lien de réinitialisation vous a été envoyé.';

        $utilisateurModel = new UtilisateurModel(Flight::db());
        $stmt = $app->db()->prepare('SELECT id FROM utilisateurs WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user !== false) {
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $utilisateurModel->setResetToken((int) $user['id'], $token, $expiresAt);

            // Envoi simulé : on écrit le lien dans le journal d'application.
            $logMessage = sprintf(
                "[%s] Réinitialisation mot de passe - E-mail: %s - Token: %s - Lien: %s/mot-de-passe-oublie/%s\n",
                date('Y-m-d H:i:s'),
                $email,
                $token,
                $app->get('flight.base_url') ?? '/',
                $token
            );
            $logDir = __DIR__ . '/../../app/log';
            if (!is_dir($logDir)) {
                mkdir($logDir, 0775, true);
            }
            file_put_contents($logDir . '/password-reset.log', $logMessage, FILE_APPEND);
        }

        $this->render('forgot-password', [
            'page_title' => 'Mot de passe oublié',
            'message' => $message,
        ]);
    }

    public function showResetForm(string $token): void
    {
        $utilisateurModel = new UtilisateurModel(Flight::db());
        $user = $utilisateurModel->getByResetToken($token);

        if ($user === null) {
            Flight::response()->status(400);
            $this->render('erreur', [
                'page_title' => 'Lien invalide',
                'message' => 'Ce lien de réinitialisation est invalide ou a expiré.',
            ]);
            return;
        }

        $this->render('reset-password', [
            'page_title' => 'Nouveau mot de passe',
            'token' => $token,
            'user_id' => (int) $user['id'],
        ]);
    }

    public function reset(string $token): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $utilisateurModel = new UtilisateurModel(Flight::db());
        $user = $utilisateurModel->getByResetToken($token);

        if ($user === null) {
            Flight::response()->status(400);
            $this->render('erreur', [
                'page_title' => 'Lien invalide',
                'message' => 'Ce lien de réinitialisation est invalide ou a expiré.',
            ]);
            return;
        }

        $app = Flight::app();
        $data = $app->request()->data;
        $newPassword = (string) ($data->password ?? '');
        $confirmPassword = (string) ($data->password_confirmation ?? '');

        if (strlen($newPassword) < 8) {
            $this->render('reset-password', [
                'page_title' => 'Nouveau mot de passe',
                'token' => $token,
                'user_id' => (int) $user['id'],
                'error' => 'Le mot de passe doit contenir au moins 8 caractères.',
            ]);
            return;
        }

        if ($newPassword !== $confirmPassword) {
            $this->render('reset-password', [
                'page_title' => 'Nouveau mot de passe',
                'token' => $token,
                'user_id' => (int) $user['id'],
                'error' => 'Les deux mots de passe ne correspondent pas.',
            ]);
            return;
        }

        try {
            $utilisateurModel->resetPassword((int) $user['id'], $newPassword);
            $utilisateurModel->clearResetToken((int) $user['id']);

            $this->addFlash('success', 'Votre mot de passe a été réinitialisé avec succès.');
            Flight::app()->redirect('/login');
        } catch (\InvalidArgumentException $exception) {
            $this->render('reset-password', [
                'page_title' => 'Nouveau mot de passe',
                'token' => $token,
                'user_id' => (int) $user['id'],
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
