<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\ClientModel;
use app\models\ReservationModel;
use app\models\TrajetModel;
use Flight;
use Throwable;

class ReservationController extends BaseController
{
    public function index(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        $model = new ReservationModel(Flight::db());
        $search = $this->searchTerm();
        $clients = $model->getClientsForFilter();
        $vehicles = $model->getVehiculesForFilter();
        $clientIds = array_map(static fn(array $client): string => (string) $client['id'], $clients);
        $vehicleIds = array_map(static fn(array $vehicle): string => (string) $vehicle['id'], $vehicles);
        $filters = [
            'status' => $this->filterValue('status', ['en_attente', 'confirmee', 'annulee']),
            'client_id' => $this->filterValue('client_id', $clientIds),
            'vehicle_id' => $this->filterValue('vehicle_id', $vehicleIds),
            'reserved_from' => $this->dateFilterValue('reserved_from'),
            'reserved_to' => $this->dateFilterValue('reserved_to'),
        ];
        $pagination = $this->paginationData($model->countAll($search, $filters));
        $this->render('reservations', [
            'page_title' => 'Réservations',
            'reservations' => $model->getAll($pagination['page_size'], $pagination['offset'], $search, $filters),
            'pagination' => $pagination,
            'search' => $search,
            'filters' => $filters,
            'filter_fields' => [
                'status' => ['label' => 'Statut', 'options' => ['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'annulee' => 'Annulée']],
                'client_id' => ['label' => 'Client', 'options' => array_column($clients, 'nom_complet', 'id')],
                'vehicle_id' => ['label' => 'Véhicule', 'options' => array_column($vehicles, 'immatriculation', 'id')],
                'reserved_from' => ['label' => 'Réservée à partir du', 'type' => 'date'],
                'reserved_to' => ['label' => 'Réservée jusqu’au', 'type' => 'date'],
            ],
        ]);
    }

    public function create(): void
    {
        if (!$this->requireAuth()) {
            return;
        }

        $query = Flight::app()->request()->query;
        $this->renderForm([
            'trajet_id' => trim((string) ($query->trajet_id ?? '')),
            'nom_complet' => '',
            'email' => '',
            'telephone' => '',
            'nombre_places' => '1',
            'statut' => 'en_attente',
        ]);
    }

    public function store(): void
    {
        if (!$this->requireAuth() || !$this->verifyCsrf()) {
            return;
        }

        $this->save();
    }

    public function edit(string $id): void
    {
        if (!$this->requireManager()) {
            return;
        }

        $reservation = (new ReservationModel(Flight::db()))->getById((int) $id);
        if ($reservation === null) {
            ErrorController::notFound('La réservation demandée est introuvable.');
            return;
        }

        $this->renderForm([
            'trajet_id' => (string) $reservation['trajet_id'],
            'nombre_places' => (string) $reservation['nombre_places'],
            'statut' => $reservation['statut'],
        ], [], $reservation);
    }

    public function update(string $id): void
    {
        if (!$this->requireManager()) {
            return;
        }

        $reservation = (new ReservationModel(Flight::db()))->getById((int) $id);
        if ($reservation === null) {
            ErrorController::notFound('La réservation demandée est introuvable.');
            return;
        }
        if (!$this->verifyCsrf()) {
            return;
        }

        $this->save($reservation);
    }

    public function confirmDelete(string $id): void
    {
        if (!$this->requireManager()) {
            return;
        }

        $reservation = (new ReservationModel(Flight::db()))->getById((int) $id);
        if ($reservation === null) {
            ErrorController::notFound('La réservation demandée est introuvable.');
            return;
        }

        $this->render('reservation-supprimer', [
            'page_title' => 'Supprimer la réservation',
            'reservation' => $reservation,
        ]);
    }

    public function delete(string $id): void
    {
        if (!$this->requireManager()) {
            return;
        }

        $model = new ReservationModel(Flight::db());
        $reservation = $model->getById((int) $id);
        if ($reservation === null) {
            ErrorController::notFound('La réservation demandée est introuvable.');
            return;
        }
        if (!$this->verifyCsrf()) {
            return;
        }

        $confirmation = (string) (Flight::app()->request()->data->confirmation ?? '');
        if ($confirmation !== '1') {
            $this->render('reservation-supprimer', [
                'page_title' => 'Supprimer la réservation',
                'reservation' => $reservation,
                'error' => 'Cochez la case de confirmation avant de supprimer.',
            ]);
            return;
        }

        try {
            $model->delete((int) $id);
            $this->addFlash('success', 'La réservation a été supprimée et ses places sont à nouveau disponibles.');
            Flight::app()->redirect('/reservations');
        } catch (Throwable $exception) {
            $this->addFlash('danger', 'La réservation n’a pas pu être supprimée. Veuillez réessayer.');
            Flight::app()->redirect('/reservations');
        }
    }

    private function save(?array $existing = null): void
    {
        $db = Flight::db();
        $trajetModel = new TrajetModel($db);
        $reservationModel = new ReservationModel($db);
        $input = $this->readFormInput();
        $errors = [];
        $transactionActive = false;

        try {
            // Verrouille l'écriture avant de lire la capacité : deux requêtes
            // concurrentes ne peuvent plus valider la même dernière place.
            $db->exec('BEGIN IMMEDIATE');
            $transactionActive = true;
            [$errors, $data] = $this->validate($input, $trajetModel, $reservationModel, $existing);

            if (empty($errors)) {
                if ($existing === null) {
                    $clientModel = new ClientModel($db);
                    $data['client_id'] = $clientModel->createOrUpdate([
                        'nom_complet' => $input['nom_complet'],
                        'email' => $input['email'],
                        'telephone' => $input['telephone'],
                    ]);
                    $reservationModel->create($data);
                    $message = 'La réservation a été créée avec succès.';
                } else {
                    $reservationModel->update((int) $existing['id'], $data);
                    $message = 'La réservation a été modifiée avec succès.';
                }
                $db->exec('COMMIT');
                $transactionActive = false;

                $this->addFlash('success', $message);
                Flight::app()->redirect('/reservations');
                return;
            }

            $db->exec('ROLLBACK');
            $transactionActive = false;
        } catch (Throwable $exception) {
            if ($transactionActive) {
                try {
                    $db->exec('ROLLBACK');
                } catch (Throwable $rollbackException) {
                    // Le message initial reste plus utile à l'utilisateur.
                }
            }

            if (strpos($exception->getMessage(), 'CAPACITE_RESERVATION_DEPASSEE') !== false) {
                $errors['nombre_places'] = 'Les places demandées viennent d’être réservées. Veuillez choisir un nombre inférieur.';
            } else {
                $errors['global'] = 'La réservation n’a pas pu être enregistrée. Veuillez réessayer.';
            }
        }

        $this->renderForm($input, $errors, $existing);
    }

    private function readFormInput(): array
    {
        $data = Flight::app()->request()->data;
        return [
            'trajet_id' => trim((string) ($data->trajet_id ?? '')),
            'nom_complet' => trim((string) ($data->nom_complet ?? '')),
            'email' => trim((string) ($data->email ?? '')),
            'telephone' => trim((string) ($data->telephone ?? '')),
            'nombre_places' => trim((string) ($data->nombre_places ?? '')),
            'statut' => trim((string) ($data->statut ?? 'en_attente')),
        ];
    }

    private function validate(
        array $input,
        TrajetModel $trajetModel,
        ReservationModel $reservationModel,
        ?array $existing
    ): array {
        $errors = [];
        $trajetId = filter_var($input['trajet_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $trajet = $trajetId !== false ? $trajetModel->getById((int) $trajetId) : null;
        if ($trajet === null) {
            $errors['trajet_id'] = 'Sélectionnez un trajet valide.';
        } else {
            $sameTrajet = $existing !== null && (int) $existing['trajet_id'] === (int) $trajet['id'];
            if (!$sameTrajet && ($trajet['statut'] !== 'programme' || strtotime($trajet['date_depart']) < time())) {
                $errors['trajet_id'] = 'Ce trajet n’est plus ouvert aux réservations.';
            }
        }

        $places = filter_var($input['nombre_places'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($places === false) {
            $errors['nombre_places'] = 'Le nombre de places doit être un entier supérieur à zéro.';
        } elseif ($trajet !== null) {
            $excludedId = $existing !== null ? (int) $existing['id'] : null;
            $reservees = $reservationModel->getPlacesReservees((int) $trajet['id'], $excludedId);
            $disponibles = (int) $trajet['capacite'] - $reservees;
            if ((int) $places > $disponibles) {
                $errors['nombre_places'] = 'Il ne reste que ' . max(0, $disponibles) . ' place(s) sur ce trajet.';
            }
        }

        $statuts = ['en_attente', 'confirmee', 'annulee'];
        $statut = $this->isManager() ? $input['statut'] : 'en_attente';
        if (!in_array($statut, $statuts, true)) {
            $errors['statut'] = 'Sélectionnez un statut valide.';
        }

        if ($existing === null) {
            if (strlen($input['nom_complet']) < 2 || strlen($input['nom_complet']) > 120) {
                $errors['nom_complet'] = 'Le nom doit contenir entre 2 et 120 caractères.';
            }
            if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Saisissez une adresse e-mail valide.';
            }
            if (!preg_match('/^[0-9+().\s-]{8,25}$/', $input['telephone'])) {
                $errors['telephone'] = 'Saisissez un numéro de téléphone valide.';
            }
        }

        $data = [
            'trajet_id' => $trajet !== null ? (int) $trajet['id'] : 0,
            'nombre_places' => $places !== false ? (int) $places : 0,
            'montant_total' => $trajet !== null && $places !== false ? (int) $trajet['prix'] * (int) $places : 0,
            'statut' => $statut,
        ];

        return [$errors, $data];
    }

    private function renderForm(array $input, array $errors = [], ?array $reservation = null): void
    {
        $trajetModel = new TrajetModel(Flight::db());
        $trajets = $trajetModel->getReservables();
        $selectedId = (int) ($input['trajet_id'] ?? 0);
        $ids = array_map(static function (array $trajet): int {
            return (int) $trajet['id'];
        }, $trajets);

        if ($selectedId > 0 && !in_array($selectedId, $ids, true)) {
            $selectedTrajet = $trajetModel->getById($selectedId);
            if ($selectedTrajet !== null) {
                $trajets[] = $selectedTrajet;
            }
        }

        $this->render('reservation-form', [
            'page_title' => $reservation === null ? 'Nouvelle réservation' : 'Modifier la réservation',
            'input' => $input,
            'errors' => $errors,
            'reservation' => $reservation,
            'trajets' => $trajets,
        ]);
    }
}
