<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLogModel;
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
            'roles' => [
                'visiteur' => 'Visiteur',
                'utilisateur' => 'Utilisateur',
                'gestionnaire' => 'Gestionnaire',
                'administrateur' => 'Administrateur',
            ],
        ]);
    }

    public function updateRole(string $id): void
    {
        if (!$this->requireAdministrator() || !$this->verifyCsrf()) {
            return;
        }

        $model = new UtilisateurModel(Flight::db());
        $utilisateur = $model->getById((int) $id);
        if ($utilisateur === null) {
            ErrorController::notFound("L'utilisateur demandé est introuvable.");
            return;
        }

        $allowed = ['visiteur', 'utilisateur', 'gestionnaire', 'administrateur'];
        $role = (string) (Flight::app()->request()->data->role ?? '');
        if (!in_array($role, $allowed, true)) {
            $this->addFlash('danger', 'Rôle invalide.');
            Flight::app()->redirect('/admin/utilisateurs/' . (int) $id);
            return;
        }

        $ancienRole = (string) $utilisateur['role'];
        if ($ancienRole === $role) {
            $this->addFlash('info', 'Le rôle est inchangé.');
            Flight::app()->redirect('/admin/utilisateurs/' . (int) $id);
            return;
        }

        $model->updateRole((int) $id, $role);
        (new AuditLogModel(Flight::db()))->log(
            (int) $_SESSION['user_id'],
            'role_change',
            'utilisateurs',
            (int) $id,
            sprintf(
                'Rôle de %s modifié : %s -> %s',
                $utilisateur['nom_complet'],
                $ancienRole,
                $role
            ),
            $_SERVER['REMOTE_ADDR'] ?? null
        );

        $this->addFlash('success', 'Le rôle a été mis à jour.');
        Flight::app()->redirect('/admin/utilisateurs/' . (int) $id);
    }
}
