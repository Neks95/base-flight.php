<?php

namespace app\controllers;

use Flight;
use PDO;

class AuthController
{
    public function showLoginForm(): void
    {
        Flight::render('login');
    }

    public function showSignupForm(): void
    {
        Flight::render('signup');
    }

    public function login(): void
    {
        $app = Flight::app();
        $data = $app->request()->data;
        $email = trim((string) ($data->email ?? ''));
        $password = (string) ($data->password ?? '');

        if ($email === '' || $password === '') {
            Flight::render('login', ['error' => 'Renseignez votre adresse e-mail et votre mot de passe.']);
            return;
        }

        $stmt = $app->db()->prepare(
            'SELECT id, nom_complet, email, password, role FROM membres WHERE email = :email LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, (string) $user['password'])) {
            Flight::render('login', ['error' => 'Adresse e-mail ou mot de passe incorrect.']);
            return;
        }

        $this->startSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = (string) $user['nom_complet'];
        $_SESSION['user_role'] = (string) $user['role'];

        $app->redirect($user['role'] === 'administrateur' ? '/admin' : '/livres');
    }

    public function signup(): void
    {
        $app = Flight::app();
        $data = $app->request()->data;
        $name = trim((string) ($data->nom_complet ?? ''));
        $email = trim((string) ($data->email ?? ''));
        $telephone = trim((string) ($data->telephone ?? ''));
        $password = (string) ($data->password ?? '');
        $passwordConfirmation = (string) ($data->password_confirmation ?? '');

        if ($name === '' || $email === '' || $password === '') {
            Flight::render('signup', ['error' => 'Le nom, l\'adresse e-mail et le mot de passe sont requis.']);
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flight::render('signup', ['error' => 'Saisissez une adresse e-mail valide.']);
            return;
        }
        if (strlen($password) < 8) {
            Flight::render('signup', ['error' => 'Le mot de passe doit contenir au moins 8 caracteres.']);
            return;
        }
        if ($password !== $passwordConfirmation) {
            Flight::render('signup', ['error' => 'Les deux mots de passe ne correspondent pas.']);
            return;
        }

        $db = $app->db();
        $exists = $db->prepare('SELECT id FROM membres WHERE email = :email LIMIT 1');
        $exists->execute(['email' => $email]);
        if ($exists->fetch(PDO::FETCH_ASSOC)) {
            Flight::render('signup', ['error' => 'Cette adresse e-mail est deja utilisee.']);
            return;
        }

        $insert = $db->prepare(
            'INSERT INTO membres (nom_complet, email, telephone, password, role)
             VALUES (:nom_complet, :email, :telephone, :password, :role)'
        );
        $insert->execute([
            'nom_complet' => $name,
            'email' => $email,
            'telephone' => $telephone !== '' ? $telephone : null,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'utilisateur',
        ]);

        $this->startSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $db->lastInsertId();
        $_SESSION['user_name'] = $name;
        $_SESSION['user_role'] = 'utilisateur';

        $app->redirect('/livres');
    }

    public function logout(): void
    {
        $this->startSession();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();
        Flight::app()->redirect('/');
    }

    private function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }
}
