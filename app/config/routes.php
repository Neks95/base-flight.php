<?php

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

	$router->get('/', function() use ($app) {
		$app->render('welcome', [ 'message' => 'You are gonna do great things!' ]);
	});

	$router->get('/hello-world/@name', function($name) {
		echo '<h1>Hello world! Oh hey '.$name.'!</h1>';
	});

	$router->group('/api', function() use ($router) {
		$router->get('/users', [ ApiExampleController::class, 'getUsers' ]);
		$router->get('/users/@id:[0-9]', [ ApiExampleController::class, 'getUser' ]);
		$router->post('/users/@id:[0-9]', [ ApiExampleController::class, 'updateUser' ]);
	});
	
	$router->get('/livres', function () {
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
}, [ SecurityHeadersMiddleware::class ]);