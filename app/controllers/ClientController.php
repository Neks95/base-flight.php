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
        $pagination = $this->paginationData($model->countAll($search));
        $this->render('clients', [
            'page_title' => 'Clients',
            'clients' => $model->getAll($pagination['page_size'], $pagination['offset'], $search),
            'pagination' => $pagination,
            'search' => $search,
        ]);
    }
}
