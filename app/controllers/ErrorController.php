<?php

declare(strict_types=1);

namespace app\controllers;

use Flight;

class ErrorController
{
    public static function notFound(string $message = 'La page demandée est introuvable.'): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $data = [
            'page_title' => 'Page introuvable',
            'message' => $message,
            'user_name' => $_SESSION['user_name'] ?? null,
            'user_role' => $_SESSION['user_role'] ?? null,
            'csrf_token' => $_SESSION['csrf_token'],
            'flash' => [],
        ];

        Flight::response()->status(404);
        $content = Flight::view()->fetch('404', $data);
        Flight::render('layout', array_merge($data, ['content' => $content]));
    }
}
