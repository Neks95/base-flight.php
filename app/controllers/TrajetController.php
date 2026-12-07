<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\ReservationModel;
use app\models\TrajetModel;
use Flight;

class TrajetController extends BaseController
{
    public function index(): void
    {
        $this->startSession();
        $trajetModel = new TrajetModel(Flight::db());
        $this->render('trajets', [
            'page_title' => 'Trajets',
            'trajets' => $trajetModel->getAll(),
        ]);
    }

    public function show(string $id): void
    {
        $this->startSession();
        $trajetModel = new TrajetModel(Flight::db());
        $trajet = $trajetModel->getById((int) $id);

        if ($trajet === null) {
            ErrorController::notFound('Le trajet demandé est introuvable.');
            return;
        }

        $reservations = [];
        if (!empty($_SESSION['user_id'])) {
            $reservationModel = new ReservationModel(Flight::db());
            $reservations = $reservationModel->getByTrajetId((int) $id);
        }

        $this->render('trajet-details', [
            'page_title' => $trajet['ville_depart'] . ' → ' . $trajet['ville_arrivee'],
            'trajet' => $trajet,
            'reservations' => $reservations,
        ]);
    }
}
