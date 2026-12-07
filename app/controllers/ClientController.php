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
        $this->render('clients', [
            'page_title' => 'Clients',
            'clients' => $model->getAll(),
        ]);
    }
}
