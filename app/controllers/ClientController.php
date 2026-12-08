<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\ClientModel;
use Flight;

class ClientController extends BaseController
{
    public function index(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        $model = new ClientModel(Flight::db());
        $search = $this->searchTerm();
        $filters = [
            'client_name' => $this->textFilterValue('client_name'),
            'reservation_count' => $this->filterValue('reservation_count', ['none', 'one', 'multiple']),
            'last_reserved_from' => $this->dateFilterValue('last_reserved_from'),
            'last_reserved_to' => $this->dateFilterValue('last_reserved_to'),
        ];
        $pagination = $this->paginationData($model->countAll($search, $filters));
        $this->render('clients', [
            'page_title' => 'Clients',
            'clients' => $model->getAll($pagination['page_size'], $pagination['offset'], $search, $filters),
            'pagination' => $pagination,
            'search' => $search,
            'filters' => $filters,
            'filter_fields' => [
                'client_name' => ['label' => 'Nom du client', 'type' => 'text'],
                'reservation_count' => ['label' => 'Nombre de réservations', 'options' => ['none' => 'Aucune', 'one' => 'Une', 'multiple' => 'Plusieurs']],
                'last_reserved_from' => ['label' => 'Dernière réservation à partir du', 'type' => 'date'],
                'last_reserved_to' => ['label' => 'Dernière réservation jusqu’au', 'type' => 'date'],
            ],
        ]);
    }
}
