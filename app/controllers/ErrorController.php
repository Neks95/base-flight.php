<?php

declare(strict_types=1);

namespace app\controllers;

use Flight;

class ErrorController
{
    public static function notFound(string $message = 'La page demandee est introuvable.'): void
    {
        Flight::response()->status(404);
        Flight::render('404', ['message' => $message]);
    }
}
