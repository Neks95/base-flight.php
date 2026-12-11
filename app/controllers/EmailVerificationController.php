<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\UtilisateurModel;
use Flight;

class EmailVerificationController extends BaseController
{
    public function verify(string $token): void
    {
        $utilisateurModel = new UtilisateurModel(Flight::db());
        $user = $utilisateurModel->getByEmailVerificationToken($token);

        if ($user === null) {
            Flight::response()->status(400);
            $this->render('erreur', [
                'page_title' => 'Lien invalide',
                'message' => 'Ce lien de vérification est invalide ou a expiré.',
            ]);
            return;
        }

        $utilisateurModel->setEmailVerified((int) $user['id']);

        $this->addFlash('success', 'Votre adresse e-mail a été vérifiée avec succès.');
        Flight::app()->redirect('/login');
    }

    public function showRequestForm(): void
    {
        $this->render('email-verification-request', [
            'page_title' => 'Renvoyer le lien de vérification',
        ]);
    }

    public function requestResend(): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $app = Flight::app();
        $data = $app->request()->data;
        $email = trim((string) ($data->email ?? ''));

        $utilisateurModel = new UtilisateurModel(Flight::db());

        // Vérification de la limite : une demande par email et par semaine maximum.
        if (!$utilisateurModel->canRequestVerification($email)) {
            $this->render('email-verification-request', [
                'page_title' => 'Renvoyer le lien de vérification',
                'message' => 'Vous avez déjà demandé un lien de vérification cette semaine. Veuillez réessayer dans quelques jours.',
            ]);
            return;
        }

        $stmt = $app->db()->prepare('SELECT id, email_verified_at FROM utilisateurs WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $message = 'Si cette adresse e-mail existe et n\'est pas encore vérifiée, un lien de vérification vous a été envoyé.';

        if ($user !== false && $user['email_verified_at'] === null) {
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $utilisateurModel->setEmailVerificationToken((int) $user['id'], $token, $expiresAt);
            $utilisateurModel->logVerificationRequest($email);

            // Envoi simulé : on écrit le lien dans le journal d'application.
            $logMessage = sprintf(
                "[%s] Vérification e-mail - E-mail: %s - Token: %s - Lien: %s\n",
                date('Y-m-d H:i:s'),
                $email,
                $token,
                $app->get('flight.base_url') ?? '/' . '/verifier-email/' . $token
            );
            $logDir = __DIR__ . '/../../app/log';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0775, true);
            }
            if (is_writable($logDir) || is_dir($logDir)) {
                @file_put_contents($logDir . '/email-verification.log', $logMessage, FILE_APPEND);
            }
        }

        $this->render('email-verification-request', [
            'page_title' => 'Renvoyer le lien de vérification',
            'message' => $message,
        ]);
    }
}
