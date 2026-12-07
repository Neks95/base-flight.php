<?php

use app\controllers\AuthController;
use app\controllers\AdminController;
use app\controllers\ErrorController;
use app\controllers\LivreController;
use app\controllers\ApiExampleController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {
	$app->map('notFound', [ ErrorController::class, 'notFound' ]);

	$router->get('/', function() {
		Flight::render('login');
	});

	$router->get('/login', [ AuthController::class, 'showLoginForm' ]);
	$router->post('/login', [ AuthController::class, 'login' ]);
	$router->get('/inscription', [ AuthController::class, 'showSignupForm' ]);
	$router->post('/inscription', [ AuthController::class, 'signup' ]);
	$router->post('/logout', [ AuthController::class, 'logout' ]);
	$router->get('/admin', [ AdminController::class, 'dashboard' ]);
	$router->get('/admin/utilisateurs', [ AdminController::class, 'users' ]);
	$router->get('/admin/utilisateurs/@id:[0-9]+', [ AdminController::class, 'showUser' ]);

	$router->get('/accueil', function() use ($app) {
		if (session_status() !== PHP_SESSION_ACTIVE) {
			session_start();
		}
		if (empty($_SESSION['user_id'])) {
			$app->redirect('/');
			return;
		}
		Flight::render('home', [
			'user_name' => $_SESSION['user_name'] ?? '',
			'user_role' => $_SESSION['user_role'] ?? 'utilisateur',
		]);
	});

	$router->get('/visiter', function() use ($app) {
		$app->redirect('/livres');
	});

	$router->get('/livres', [ LivreController::class, 'index' ]);
	$router->get('/livres/@id:[0-9]+', [ LivreController::class, 'show' ]);

	$router->get('/hello-world/@name', function($name) {
		echo '<h1>Hello world! Oh hey '.$name.'!</h1>';
	});

	$router->group('/api', function() use ($router) {
		$router->get('/users', [ ApiExampleController::class, 'getUsers' ]);
		$router->get('/users/@id:[0-9]', [ ApiExampleController::class, 'getUser' ]);
		$router->post('/users/@id:[0-9]', [ ApiExampleController::class, 'updateUser' ]);
	});

	$router->get('/api/livres', function () {
		$db = Flight::db();
		$sql = 'SELECT id, titre, auteur, isbn, exemplaires_totaux, exemplaires_disponibles, cree_le
		        FROM livres
		        ORDER BY id DESC';
		$livres = $db->query($sql)->fetchAll();

		Flight::json([
			'total' => count($livres),
			'livres' => $livres,
		]);
	});

	});
