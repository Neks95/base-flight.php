<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\UtilisateurModel;
use Flight;

class AdminController extends BaseController
{
    public function users(): void
    {
        if (!$this->requireAdministrator()) {
            return;
        }

        $utilisateurModel = new UtilisateurModel(Flight::db());
        $search = $this->searchTerm();
        $pagination = $this->paginationData($utilisateurModel->countAll($search));
        $this->render('admin-users', [
            'page_title' => 'Utilisateurs',
            'utilisateurs' => $utilisateurModel->getAll($pagination['page_size'], $pagination['offset'], $search),
            'pagination' => $pagination,
            'search' => $search,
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
