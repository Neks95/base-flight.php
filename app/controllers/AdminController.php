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
        $filters = ['role' => $this->filterValue('role', ['visiteur', 'utilisateur', 'gestionnaire', 'administrateur'])];
        $sorting = $this->sortData(['nom' => 'Nom', 'email' => 'E-mail', 'telephone' => 'Téléphone', 'role' => 'Rôle'], 'id', 'desc');
        $pagination = $this->paginationData($utilisateurModel->countAll($search, $filters));
        $this->render('admin-users', [
            'page_title' => 'Utilisateurs',
            'utilisateurs' => $utilisateurModel->getAll($pagination['page_size'], $pagination['offset'], $search, $filters, $sorting['sort'], $sorting['direction']),
            'pagination' => $pagination,
            'search' => $search,
            'filters' => $filters,
            'sort' => $sorting['sort'], 'dir' => $sorting['direction'], 'sort_fields' => $sorting['sort_fields'],
            'filter_fields' => [
                'role' => ['label' => 'Rôle', 'options' => ['visiteur' => 'Visiteur', 'utilisateur' => 'Utilisateur', 'gestionnaire' => 'Gestionnaire', 'administrateur' => 'Administrateur']],
            ],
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
