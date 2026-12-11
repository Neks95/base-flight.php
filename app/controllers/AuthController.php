<?php

declare(strict_types=1);

namespace app\controllers;

use Flight;
use app\models\AuditLogModel;
use app\models\UtilisateurModel;
use PDO;
use PDOException;

class AuthController extends BaseController
{
    public function showLoginForm(): void
    {
        $this->render('login', ['page_title' => 'Connexion']);
    }

    public function showSignupForm(): void
    {
        $this->render('signup', ['page_title' => 'Inscription']);
    }

    public function login(): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $app = Flight::app();
        $data = $app->request()->data;
        $email = trim((string) ($data->email ?? ''));
        $password = (string) ($data->password ?? '');

        if ($email === '' || $password === '') {
            $this->render('login', [
                'page_title' => 'Connexion',
                'error' => 'Renseignez votre adresse e-mail et votre mot de passe.',
                'old' => ['email' => $email],
            ]);
            return;
        }

        try {
            $stmt = $app->db()->prepare(
                'SELECT id, nom_complet, email, password, role, email_verified_at FROM utilisateurs WHERE email = :email LIMIT 1'
            );
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            $this->render('login', [
                'page_title' => 'Connexion',
                'error' => 'La connexion est temporairement indisponible. Veuillez réessayer.',
                'old' => ['email' => $email],
            ]);
            return;
        }

        if (!$user || !password_verify($password, (string) $user['password'])) {
            $auditLogModel = new AuditLogModel($app->db());
            $auditLogModel->log(null, 'login_failed', 'utilisateurs', null, 'Tentative de connexion échouée pour : ' . $email, $_SERVER['REMOTE_ADDR'] ?? null);

            $this->render('login', [
                'page_title' => 'Connexion',
                'error' => 'Adresse e-mail ou mot de passe incorrect.',
                'old' => ['email' => $email],
            ]);
            return;
        }

        $auditLogModel = new AuditLogModel($app->db());
        $auditLogModel->log((int) $user['id'], 'login_success', 'utilisateurs', (int) $user['id'], 'Connexion réussie', $_SERVER['REMOTE_ADDR'] ?? null);

        if ($user['email_verified_at'] === null) {
            $this->addFlash('warning', 'Votre adresse e-mail n\'est pas encore vérifiée. Veuillez consulter votre boîte mail ou demander un nouveau lien.');
            Flight::app()->redirect('/renvoyer-verification');
            return;
        }

        $this->startSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = (string) $user['nom_complet'];
        $_SESSION['user_role'] = (string) $user['role'];
        $this->addFlash('success', 'Bienvenue, ' . $user['nom_complet'] . ' !');

        $app->redirect($user['role'] === 'administrateur' ? '/admin' : '/trajets');
    }

    public function signup(): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $app = Flight::app();
        $data = $app->request()->data;
        $name = trim((string) ($data->nom_complet ?? ''));
        $email = trim((string) ($data->email ?? ''));
        $telephone = trim((string) ($data->telephone ?? ''));
        $password = (string) ($data->password ?? '');
        $passwordConfirmation = (string) ($data->password_confirmation ?? '');
        $old = ['nom_complet' => $name, 'email' => $email, 'telephone' => $telephone];

        if ($name === '' || $email === '' || $password === '') {
            $this->renderSignupError('Le nom, l\'adresse e-mail et le mot de passe sont requis.', $old);
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->renderSignupError('Saisissez une adresse e-mail valide.', $old);
            return;
        }
        if (strlen($password) < 8) {
            $this->renderSignupError('Le mot de passe doit contenir au moins 8 caractères.', $old);
            return;
        }
        if ($password !== $passwordConfirmation) {
            $this->renderSignupError('Les deux mots de passe ne correspondent pas.', $old);
            return;
        }

        $db = $app->db();
        try {
            $exists = $db->prepare('SELECT id FROM utilisateurs WHERE email = :email LIMIT 1');
            $exists->execute(['email' => $email]);
            if ($exists->fetch(PDO::FETCH_ASSOC)) {
                $this->renderSignupError('Cette adresse e-mail est déjà utilisée.', $old);
                return;
            }

            $insert = $db->prepare(
                'INSERT INTO utilisateurs (nom_complet, email, telephone, password, role, email_verification_token, email_verification_token_expires_at)
                 VALUES (:nom_complet, :email, :telephone, :password, :role, :email_verification_token, :email_verification_token_expires_at)'
            );
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $insert->execute([
                'nom_complet' => $name,
                'email' => $email,
                'telephone' => $telephone !== '' ? $telephone : null,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'utilisateur',
                'email_verification_token' => $token,
                'email_verification_token_expires_at' => $expiresAt,
            ]);
            $utilisateurModel = new UtilisateurModel($db);
            $utilisateurModel->logVerificationRequest($email);

            // Envoi simulé : on écrit le lien dans le journal d'application.
            $logMessage = sprintf(
                "[%s] Vérification e-mail - E-mail: %s - Token: %s - Lien: %s/verifier-email/%s\n",
                date('Y-m-d H:i:s'),
                $email,
                $token,
                $app->get('flight.base_url') ?? '/',
                $token
            );
            $logDir = __DIR__ . '/../../app/log';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0775, true);
            }
            if (is_writable($logDir) || is_dir($logDir)) {
                @file_put_contents($logDir . '/email-verification.log', $logMessage, FILE_APPEND);
            }

            // Construire l'URL absolue complète pour l'affichage.
            $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://')
                . $_SERVER['HTTP_HOST']
                . ($app->get('flight.base_url') === '/' ? '' : $app->get('flight.base_url'));
            $verificationLink = $baseUrl . '/verifier-email/' . $token;

            $this->render('signup', [
                'page_title' => 'Inscription',
                'verificationLink' => $verificationLink,
                'verificationEmail' => $email,
            ]);
            return;

            // Envoi simulé : on écrit le lien dans le journal d'application.
            $logMessage = sprintf(
                "[%s] Vérification e-mail - E-mail: %s - Token: %s - Lien: %s/verifier-email/%s\n",
                date('Y-m-d H:i:s'),
                $email,
                $token,
                $app->get('flight.base_url') ?? '/',
                $token
            );
            $logDir = __DIR__ . '/../../app/log';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0775, true);
            }
            if (is_writable($logDir) || is_dir($logDir)) {
                @file_put_contents($logDir . '/email-verification.log', $logMessage, FILE_APPEND);
            }
        } catch (PDOException $exception) {
            $this->renderSignupError('L’inscription est temporairement indisponible. Veuillez réessayer.', $old);
            return;
        }

        $this->startSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $db->lastInsertId();
        $_SESSION['user_name'] = $name;
        $_SESSION['user_role'] = 'utilisateur';
        $this->addFlash('success', 'Votre compte a été créé. Vérifiez votre adresse e-mail pour activer votre compte.');

        $app->redirect('/trajets');
    }

    public function logout(): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $this->startSession();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();
        $this->startSession();
        $this->addFlash('success', 'Vous êtes maintenant déconnecté.');
        Flight::app()->redirect('/login');
    }

    private function renderSignupError(string $message, array $old): void
    {
        $this->render('signup', [
            'page_title' => 'Inscription',
            'error' => $message,
            'old' => $old,
        ]);
    }
}
