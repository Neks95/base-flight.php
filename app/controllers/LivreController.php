<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\LivreModel;
use Flight;

class LivreController
{
    public function index(): void
    {
        $this->startSession();
        $livreModel = new LivreModel(Flight::db());
        Flight::render('livres', [
            'livres' => $livreModel->getAll(),
            'user_name' => $_SESSION['user_name'] ?? null,
            'user_role' => $_SESSION['user_role'] ?? null,
        ]);
    }

    public function show(string $id): void
    {
        $this->startSession();
        $livreModel = new LivreModel(Flight::db());
        $livre = $livreModel->getById((int) $id);

        if ($livre === null) {
            ErrorController::notFound('Le livre demande est introuvable.');
            return;
        }

        Flight::render('livre-details', [
            'livre' => $livre,
            'user_name' => $_SESSION['user_name'] ?? null,
            'user_role' => $_SESSION['user_role'] ?? null,
        ]);
    }

    private function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }
}
