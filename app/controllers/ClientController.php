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
        $pagination = $this->paginationData($model->countAll());
        $this->render('clients', [
            'page_title' => 'Clients',
            'clients' => $model->getAll($pagination['page_size'], $pagination['offset']),
            'pagination' => $pagination,
        ]);
    }
}
