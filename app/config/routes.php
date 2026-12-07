<?php

use app\controllers\AdminController;
use app\controllers\AuthController;
use app\controllers\ErrorController;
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
    $router->get('/trajets/@id:[0-9]+', [TrajetController::class, 'show']);

    $router->get('/admin', [AdminController::class, 'dashboard']);
    $router->get('/admin/utilisateurs', [AdminController::class, 'users']);
    $router->get('/admin/utilisateurs/@id:[0-9]+', [AdminController::class, 'showUser']);

    $router->get('/api/trajets', function () {
        $trajets = (new TrajetModel(Flight::db()))->getAll();
        Flight::json([
            'total' => count($trajets),
            'trajets' => $trajets,
        ]);
    });
});
