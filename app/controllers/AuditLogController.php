<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLogModel;
use Flight;

class AuditLogController extends BaseController
{
    public function index(): void
    {
        if (!$this->requireAdministrator()) {
            return;
        }

        $model = new AuditLogModel(Flight::db());
        $search = $this->searchTerm();
        $actions = $model->getDistinctActions();
        $users = $model->getUsers();

        $filters = [
            'action' => $this->filterValue('action', $actions),
            'user_id' => $this->filterValue('user_id', array_map('strval', array_column($users, 'id'))),
            'date_from' => $this->dateFilterValue('date_from'),
            'date_to' => $this->dateFilterValue('date_to'),
        ];

        $pagination = $this->paginationData($model->countAll($search, $filters));
        $this->render('audit-log', [
            'page_title' => 'Journal des actions',
            'logs' => $model->getAll($pagination['page_size'], $pagination['offset'], $search, $filters),
            'pagination' => $pagination,
            'search' => $search,
            'filters' => $filters,
            'filter_fields' => [
                'action' => [
                    'label' => 'Action',
                    'options' => $actions === [] ? [] : array_combine($actions, $actions),
                ],
                'user_id' => [
                    'label' => 'Utilisateur',
                    'options' => array_column($users, 'nom_complet', 'id'),
                ],
                'date_from' => ['label' => 'Du', 'type' => 'date'],
                'date_to' => ['label' => 'Au', 'type' => 'date'],
            ],
        ]);
    }
}
