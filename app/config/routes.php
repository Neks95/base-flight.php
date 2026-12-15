<?php

use app\controllers\AuditLogController;
use app\controllers\AdminController;
use app\controllers\AuthController;
use app\controllers\ClientController;
use app\controllers\DashboardController;
use app\controllers\ErrorController;
use app\controllers\EmailVerificationController;
use app\controllers\ForgotPasswordController;
use app\controllers\ProfileController;
use app\controllers\ReservationController;
use app\controllers\TrajetController;
use app\models\TrajetModel;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('', function (Router $router) use ($app) {
    $app->map('notFound', [ErrorController::class, 'notFound']);

    $router->get('/', [AuthController::class, 'showLoginForm']);
    $router->get('/login', [AuthController::class, 'showLoginForm']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/inscription', [AuthController::class, 'showSignupForm']);
    $router->post('/inscription', [AuthController::class, 'signup']);
    $router->post('/logout', [AuthController::class, 'logout']);

    $router->get('/mot-de-passe-oublie', [ForgotPasswordController::class, 'showRequestForm']);
    $router->post('/mot-de-passe-oublie', [ForgotPasswordController::class, 'requestReset']);
    $router->get('/mot-de-passe-oublie/@token', [ForgotPasswordController::class, 'showResetForm']);
    $router->post('/mot-de-passe-oublie/@token', [ForgotPasswordController::class, 'reset']);

    $router->get('/verifier-email/@token', [EmailVerificationController::class, 'verify']);
    $router->get('/renvoyer-verification', [EmailVerificationController::class, 'showRequestForm']);
    $router->post('/renvoyer-verification', [EmailVerificationController::class, 'requestResend']);

    $router->get('/accueil', function () use ($app) {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $app->redirect(empty($_SESSION['user_id']) ? '/login' : '/trajets');
    });

    $router->get('/visiter', function () use ($app) {
        $app->redirect('/trajets');
    });

    $router->get('/trajets', [TrajetController::class, 'index']);
    $router->get('/trajets/nouveau', [TrajetController::class, 'create']);
    $router->post('/trajets', [TrajetController::class, 'store']);
    $router->get('/trajets/@id:[0-9]+', [TrajetController::class, 'show']);
    $router->get('/trajets/@id:[0-9]+/modifier', [TrajetController::class, 'edit']);
    $router->post('/trajets/@id:[0-9]+/modifier', [TrajetController::class, 'update']);
    $router->get('/trajets/@id:[0-9]+/supprimer', [TrajetController::class, 'confirmDelete']);
    $router->post('/trajets/@id:[0-9]+/supprimer', [TrajetController::class, 'delete']);
    $router->post('/trajets/@id:[0-9]+/suppression-definitive', [TrajetController::class, 'hardDelete']);

    $router->get('/reservations', [ReservationController::class, 'index']);
    $router->get('/reservations/nouvelle', [ReservationController::class, 'create']);
    $router->post('/reservations', [ReservationController::class, 'store']);
    $router->get('/reservations/@id:[0-9]+', [ReservationController::class, 'show']);
    $router->get('/reservations/@id:[0-9]+/modifier', [ReservationController::class, 'edit']);
    $router->post('/reservations/@id:[0-9]+/modifier', [ReservationController::class, 'update']);
    $router->get('/reservations/@id:[0-9]+/supprimer', [ReservationController::class, 'confirmDelete']);
    $router->post('/reservations/@id:[0-9]+/supprimer', [ReservationController::class, 'delete']);
    $router->post('/reservations/@id:[0-9]+/suppression-definitive', [ReservationController::class, 'hardDelete']);
    $router->get('/clients', [ClientController::class, 'index']);

    $router->get('/profil', [ProfileController::class, 'show']);
    $router->post('/profil', [ProfileController::class, 'update']);
    $router->post('/profil/mot-de-passe', [ProfileController::class, 'updatePassword']);

    $router->get('/tableau-de-bord', [DashboardController::class, 'index']);
    $router->get('/admin', [DashboardController::class, 'admin']);
    $router->get('/admin/utilisateurs', [AdminController::class, 'users']);
    $router->get('/admin/utilisateurs/@id:[0-9]+', [AdminController::class, 'showUser']);
    $router->post('/admin/utilisateurs/@id:[0-9]+/role', [AdminController::class, 'updateRole']);

    $router->get('/admin/journal', [AuditLogController::class, 'index']);

    $router->get('/api/trajets', function () {
        $trajets = (new TrajetModel(Flight::db()))->getAll();
        Flight::json([
            'total' => count($trajets),
            'trajets' => $trajets,
        ]);
    });

    
});
