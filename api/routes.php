<?php

use api\DeprecationMiddleware;
use api\v1\CommandeControllerV1;
use api\v2\CommandeControllerV2;
use api\Reponse;

use app\controllers\ErrorController;

Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',      [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id:[0-9]+', [CommandeControllerV1::class, 'lire']);
    Flight::route('POST /commandes',     [CommandeControllerV1::class, 'creer']);
    Flight::route('PUT /commandes/@id:[0-9]+', [CommandeControllerV1::class, 'modifier']);
    Flight::route('DELETE /commandes/@id:[0-9]+', [CommandeControllerV1::class, 'supprimer']);
}, [new DeprecationMiddleware()]);

Flight::group('/api/v2', function () {
    Flight::route('GET /commandes',      [CommandeControllerV2::class, 'lister']);
    Flight::route('GET /commandes/@id:[0-9]+', [CommandeControllerV2::class, 'lire']);
    Flight::route('POST /commandes',     [CommandeControllerV2::class, 'creer']);
    Flight::route('PUT /commandes/@id:[0-9]+', [CommandeControllerV2::class, 'modifier']);
    Flight::route('DELETE /commandes/@id:[0-9]+', [CommandeControllerV2::class, 'supprimer']);
});

Flight::map('notFound', function () {
    if (str_starts_with(Flight::request()->url, '/api')) {
        Reponse::erreur('Route introuvable', 404);
    } else {
        Flight::map('notFound', [ErrorController::class, 'notFound']);
    }
});
