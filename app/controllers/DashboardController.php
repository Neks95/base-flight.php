<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\DashboardModel;
use Flight;

class DashboardController extends BaseController
{
    public function index(): void
    {
        if (!$this->requireManager()) {
            return;
        }

        $this->renderDashboard();
    }

    public function admin(): void
    {
        if (!$this->requireAdministrator()) {
            return;
        }

        $this->renderDashboard();
    }

    private function renderDashboard(): void
    {
        $model = new DashboardModel(Flight::db());
        $periode = filter_var($_GET['periode'] ?? 7, FILTER_VALIDATE_INT);
        $periode = in_array($periode, [7, 30, 90, 365], true) ? $periode : 7;
        $graphique = $model->getReservationsPeriode($periode);
        $maximum = 1;
        foreach ($graphique as $jour) {
            $maximum = max($maximum, $jour['nombre']);
        }

        $this->render('tableau-de-bord', [
            'page_title' => 'Tableau de bord',
            'indicateurs' => $model->getIndicateurs($periode),
            'periode' => $periode,
            'graphique' => $graphique,
            'maximum_graphique' => $maximum,
            'dernieres_reservations' => $model->getDernieresReservations(),
        ]);
    }
}
