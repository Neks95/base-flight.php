<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\MembreModel;
use Flight;

class AdminController
{
    public function dashboard(): void
    {
        if (!$this->requireAdministrator()) {
            return;
        }

        Flight::render('admin-dashboard', [
            'user_name' => $_SESSION['user_name'] ?? '',
        ]);
    }

    public function users(): void
    {
        if (!$this->requireAdministrator()) {
            return;
        }

        $membreModel = new MembreModel(Flight::db());
        Flight::render('admin-users', [
            'membres' => $membreModel->getAll(),
            'user_name' => $_SESSION['user_name'] ?? '',
        ]);
    }

    public function showUser(string $id): void
    {
        if (!$this->requireAdministrator()) {
            return;
        }

        $membreModel = new MembreModel(Flight::db());
        $membre = $membreModel->getById((int) $id);
        if ($membre === null) {
            ErrorController::notFound("L'utilisateur demande est introuvable.");
            return;
        }

        Flight::render('admin-user-details', [
            'membre' => $membre,
            'user_name' => $_SESSION['user_name'] ?? '',
        ]);
    }

    private function requireAdministrator(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (empty($_SESSION['user_id'])) {
            Flight::app()->redirect('/');
            return false;
        }

        if (($_SESSION['user_role'] ?? '') !== 'administrateur') {
            Flight::app()->redirect('/livres');
            return false;
        }

        return true;
    }
}
