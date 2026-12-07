<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\UtilisateurModel;
use Flight;

class AdminController extends BaseController
{
    public function dashboard(): void
    {
        if (!$this->requireAdministrator()) {
            return;
        }

        $this->render('admin-dashboard', ['page_title' => 'Administration']);
    }

    public function users(): void
    {
        if (!$this->requireAdministrator()) {
            return;
        }

        $utilisateurModel = new UtilisateurModel(Flight::db());
        $this->render('admin-users', [
            'page_title' => 'Utilisateurs',
            'utilisateurs' => $utilisateurModel->getAll(),
        ]);
    }

    public function showUser(string $id): void
    {
        if (!$this->requireAdministrator()) {
            return;
        }

        $utilisateurModel = new UtilisateurModel(Flight::db());
        $utilisateur = $utilisateurModel->getById((int) $id);
        if ($utilisateur === null) {
            ErrorController::notFound("L'utilisateur demandé est introuvable.");
            return;
        }

        $this->render('admin-user-details', [
            'page_title' => 'Fiche utilisateur',
            'utilisateur' => $utilisateur,
        ]);
    }
}
