<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLogModel;
use app\models\ReservationModel;
use app\models\TrajetModel;
use DateTime;
use Flight;
use PDOException;

class TrajetController extends BaseController
{
    public function index(): void
    {
        $this->startSession();
        $trajetModel = new TrajetModel(Flight::db());
        $search = $this->searchTerm();
        $statuts = $trajetModel->getStatuts();
        $categories = $trajetModel->getCategories();
        $cities = $trajetModel->getVilles();
        $cityIds = array_map(static fn(array $city): string => (string) $city['id'], $cities);
        $vehicles = $trajetModel->getVehiculesUtilises();
        $vehicleIds = array_map(static fn(array $vehicle): string => (string) $vehicle['id'], $vehicles);
        $filters = [
            'status' => $this->filterValue('status', array_column($statuts, 'code')),
            'category_id' => $this->filterValue('category_id', array_map('strval', array_column($categories, 'id'))),
            'city_id' => $this->filterValue('city_id', $cityIds),
            'vehicle_id' => $this->filterValue('vehicle_id', $vehicleIds),
            'departure_from' => $this->dateFilterValue('departure_from'),
            'departure_to' => $this->dateFilterValue('departure_to'),
        ];
        $sorting = $this->sortData([
            'itineraire' => 'Itinéraire', 'date_depart' => 'Départ', 'vehicule' => 'Véhicule',
            'places' => 'Places', 'prix' => 'Tarif', 'statut' => 'Statut',
        ], 'date_depart', 'desc');
        $pagination = $this->paginationData($trajetModel->countAll($search, $filters));
        $this->render('trajets', [
            'page_title' => 'Trajets',
            'trajets' => $trajetModel->getAll($pagination['page_size'], $pagination['offset'], $search, $filters, $sorting['sort'], $sorting['direction']),
            'pagination' => $pagination,
            'search' => $search,
            'filters' => $filters,
            'sort' => $sorting['sort'], 'dir' => $sorting['direction'], 'sort_fields' => $sorting['sort_fields'],
            'filter_fields' => [
                'status' => ['label' => 'Statut', 'options' => array_column($statuts, 'libelle', 'code')],
                'category_id' => ['label' => 'Categorie de vehicule', 'options' => array_column($categories, 'libelle', 'id')],
                'city_id' => ['label' => 'Ville de départ ou d’arrivée', 'options' => array_column($cities, 'nom', 'id')],
                'vehicle_id' => ['label' => 'Véhicule', 'options' => array_column($vehicles, 'immatriculation', 'id')],
                'departure_from' => ['label' => 'Départ à partir du', 'type' => 'date'],
                'departure_to' => ['label' => 'Départ jusqu’au', 'type' => 'date'],
            ],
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
            $ownerId = $this->isManager() ? null : (int) $_SESSION['user_id'];
            $reservations = $reservationModel->getByTrajetId((int) $id, $ownerId);
        }

        $this->render('trajet-details', [
            'page_title' => $trajet['ville_depart'] . ' → ' . $trajet['ville_arrivee'],
            'trajet' => $trajet,
            'reservations' => $reservations,
            'breadcrumbs' => [
                ['label' => 'Trajets', 'url' => '/trajets'],
                ['label' => $trajet['ville_depart'] . ' → ' . $trajet['ville_arrivee']],
            ],
        ]);
    }

    public function create(): void
    {
        if (!$this->requireManager()) {
            return;
        }

        $this->renderForm([
            'ville_depart_id' => '',
            'ville_arrivee_id' => '',
            'date_depart' => date('Y-m-d\TH:i', strtotime('+1 day')),
            'prix' => '',
            'vehicule_id' => '',
            'chauffeur_id' => '',
            'statut' => 'programme',
            'notes' => '',
        ]);
    }

    public function store(): void
    {
        if (!$this->requireManager() || !$this->verifyCsrf()) {
            return;
        }

        $model = new TrajetModel(Flight::db());
        $input = $this->readFormInput();
        [$errors, $data] = $this->validate($input, $model);

        if (empty($errors)) {
            try {
                $id = $model->create($data);
                $this->addFlash('success', 'Le trajet a été créé avec succès.');
                Flight::app()->redirect('/trajets/' . $id);
                return;
            } catch (PDOException $exception) {
                $errors['global'] = 'Le trajet n’a pas pu être enregistré. Veuillez réessayer.';
            }
        }

        $this->renderForm($input, $errors);
    }

    public function edit(string $id): void
    {
        if (!$this->requireManager()) {
            return;
        }

        $model = new TrajetModel(Flight::db());
        $trajet = $model->getById((int) $id);
        if ($trajet === null) {
            ErrorController::notFound('Le trajet demandé est introuvable.');
            return;
        }

        $trajet['date_depart'] = date('Y-m-d\TH:i', strtotime($trajet['date_depart']));
        $this->renderForm($trajet, [], (int) $id);
    }

    public function update(string $id): void
    {
        if (!$this->requireManager()) {
            return;
        }

        $model = new TrajetModel(Flight::db());
        $currentTrajet = $model->getById((int) $id);
        if ($currentTrajet === null) {
            ErrorController::notFound('Le trajet demandé est introuvable.');
            return;
        }
        if (!$this->verifyCsrf()) {
            return;
        }

        $input = $this->readFormInput();
        [$errors, $data] = $this->validate($input, $model, (int) $id, $currentTrajet['statut']);

        if (empty($errors)) {
            try {
                $model->update((int) $id, $data);
                $this->addFlash('success', 'Le trajet a été modifié avec succès.');
                Flight::app()->redirect('/trajets/' . (int) $id);
                return;
            } catch (PDOException $exception) {
                if (strpos($exception->getMessage(), 'VEHICULE_TROP_PETIT') !== false) {
                    $errors['vehicule_id'] = 'Ce véhicule est trop petit pour les places déjà réservées sur ce trajet.';
                } else {
                    $errors['global'] = 'Le trajet n’a pas pu être modifié. Veuillez réessayer.';
                }
            }
        }

        $this->renderForm($input, $errors, (int) $id);
    }

    public function confirmDelete(string $id): void
    {
        if (!$this->requireManager()) {
            return;
        }

        $model = new TrajetModel(Flight::db());
        $trajet = $model->getById((int) $id);
        if ($trajet === null) {
            ErrorController::notFound('Le trajet demandé est introuvable.');
            return;
        }

        $this->render('trajet-supprimer', [
            'page_title' => 'Supprimer le trajet',
            'trajet' => $trajet,
            'nombre_reservations' => $model->countReservations((int) $id),
            'breadcrumbs' => [
                ['label' => 'Trajets', 'url' => '/trajets'],
                ['label' => $trajet['ville_depart'] . ' → ' . $trajet['ville_arrivee'], 'url' => '/trajets/' . (int) $id],
                ['label' => 'Supprimer'],
            ],
        ]);
    }

    public function delete(string $id): void
    {
        if (!$this->requireManager()) {
            return;
        }

        $model = new TrajetModel(Flight::db());
        $trajet = $model->getById((int) $id);
        if ($trajet === null) {
            ErrorController::notFound('Le trajet demandé est introuvable.');
            return;
        }
        if (!$this->verifyCsrf()) {
            return;
        }

        $nombreReservations = $model->countReservations((int) $id);
        $confirmation = (string) (Flight::app()->request()->data->confirmation ?? '');
        if ($confirmation !== '1') {
            $this->render('trajet-supprimer', [
                'page_title' => 'Supprimer le trajet',
                'trajet' => $trajet,
                'nombre_reservations' => $nombreReservations,
                'error' => 'Cochez la case de confirmation avant de supprimer.',
            ]);
            return;
        }

        try {
            $model->softDelete((int) $id);
            $auditLogModel = new AuditLogModel($app->db());
            $auditLogModel->log((int) $_SESSION['user_id'], 'trajet_delete', 'trajets', (int) $id, 'Suppression logique du trajet : ' . $trajet['ville_depart'] . ' → ' . $trajet['ville_arrivee'], $_SERVER['REMOTE_ADDR'] ?? null);
            $this->addFlash('success', 'Le trajet a été supprimé logiquement. Ses reservations restent conservees.');
            Flight::app()->redirect('/trajets');
        } catch (PDOException $exception) {
            $this->addFlash('danger', 'Le trajet n’a pas pu être supprimé. Vérifiez ses données liées.');
            Flight::app()->redirect('/trajets/' . (int) $id);
        }
    }

    public function hardDelete(string $id): void
    {
        if (!$this->requireAdministrator()) {
            return;
        }

        $model = new TrajetModel(Flight::db());
        $trajet = $model->getById((int) $id, true);
        if ($trajet === null) {
            ErrorController::notFound('Le trajet demandé est introuvable.');
            return;
        }
        if (!$this->verifyCsrf()) {
            return;
        }

        $confirmation = (string) (Flight::app()->request()->data->confirmation ?? '');
        if ($confirmation !== '1') {
            $this->addFlash('danger', 'La confirmation est obligatoire pour une suppression définitive.');
            Flight::app()->redirect('/trajets');
            return;
        }
        if ($model->countReservations((int) $id) > 0) {
            $this->addFlash('danger', 'Suppression définitive impossible : des lignes de réservation sont liées à ce trajet.');
            Flight::app()->redirect('/trajets');
            return;
        }

        try {
            $model->hardDelete((int) $id);
            $auditLogModel = new AuditLogModel($app->db());
            $auditLogModel->log((int) $_SESSION['user_id'], 'trajet_delete_permanent', 'trajets', (int) $id, 'Suppression définitive du trajet : ' . $trajet['ville_depart'] . ' → ' . $trajet['ville_arrivee'], $_SERVER['REMOTE_ADDR'] ?? null);
            $this->addFlash('success', 'Le trajet a été supprimé définitivement.');
        } catch (PDOException $exception) {
            $this->addFlash('danger', 'Le trajet n’a pas pu être supprimé définitivement.');
        }
        Flight::app()->redirect('/trajets');
    }

    private function readFormInput(): array
    {
        $data = Flight::app()->request()->data;
        return [
            'ville_depart_id' => trim((string) ($data->ville_depart_id ?? '')),
            'ville_arrivee_id' => trim((string) ($data->ville_arrivee_id ?? '')),
            'date_depart' => trim((string) ($data->date_depart ?? '')),
            'prix' => trim((string) ($data->prix ?? '')),
            'vehicule_id' => trim((string) ($data->vehicule_id ?? '')),
            'chauffeur_id' => trim((string) ($data->chauffeur_id ?? '')),
            'statut' => trim((string) ($data->statut ?? 'programme')),
            'notes' => trim((string) ($data->notes ?? '')),
        ];
    }

    private function validate(array $input, TrajetModel $model, ?int $trajetId = null, ?string $currentStatus = null): array
    {
        $errors = [];
        $villeDepartId = filter_var($input['ville_depart_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($villeDepartId === false || !$model->villeExiste((int) $villeDepartId)) {
            $errors['ville_depart_id'] = 'Sélectionnez une ville de départ valide.';
        }
        $villeArriveeId = filter_var($input['ville_arrivee_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($villeArriveeId === false || !$model->villeExiste((int) $villeArriveeId)) {
            $errors['ville_arrivee_id'] = 'Sélectionnez une ville d’arrivée valide.';
        }
        if ($villeDepartId !== false && $villeArriveeId !== false && (int) $villeDepartId === (int) $villeArriveeId) {
            $errors['ville_arrivee_id'] = 'La ville d’arrivée doit être différente de la ville de départ.';
        }

        $date = DateTime::createFromFormat('Y-m-d\TH:i', $input['date_depart']);
        if ($date === false || $date->format('Y-m-d\TH:i') !== $input['date_depart']) {
            $errors['date_depart'] = 'Saisissez une date et une heure valides.';
        }

        $prix = filter_var($input['prix'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($prix === false) {
            $errors['prix'] = 'Le tarif doit être un nombre entier positif ou nul.';
        }

        $vehiculeId = filter_var($input['vehicule_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($vehiculeId === false || !$model->vehiculeExiste((int) $vehiculeId)) {
            $errors['vehicule_id'] = 'Sélectionnez un véhicule actif.';
        } elseif ($trajetId !== null) {
            $capacite = $model->getVehiculeCapacite((int) $vehiculeId);
            $placesReservees = (new ReservationModel(Flight::db()))->getPlacesReservees($trajetId);
            if ($capacite !== null && $capacite < $placesReservees) {
                $errors['vehicule_id'] = 'Ce véhicule possède ' . $capacite . ' place(s), mais ' . $placesReservees . ' sont déjà réservées sur ce trajet.';
            }
        }
        $chauffeurId = filter_var($input['chauffeur_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($chauffeurId === false || !$model->chauffeurExiste((int) $chauffeurId)) {
            $errors['chauffeur_id'] = 'Sélectionnez un chauffeur actif.';
        }

        if (!$model->statutExiste($input['statut'])) {
            $errors['statut'] = 'Sélectionnez un statut valide.';
        }
        if ($currentStatus !== null && $input['statut'] !== $currentStatus) {
            $transitions = [
                'programme' => ['en_cours', 'annule'],
                'en_cours' => ['termine', 'annule'],
                'termine' => [],
                'annule' => [],
            ];
            if (!in_array($input['statut'], $transitions[$currentStatus] ?? [], true)) {
                $errors['statut'] = 'Cette transition de statut n’est pas autorisée.';
            }
        }
        if ($date !== false && $input['statut'] === 'programme' && $date < new DateTime()) {
            $errors['date_depart'] = 'Un trajet programmé doit avoir une date de départ future.';
        }
        if (strlen($input['notes']) > 500) {
            $errors['notes'] = 'Les notes ne doivent pas dépasser 500 caractères.';
        }

        $data = [
            'ville_depart_id' => $villeDepartId !== false ? (int) $villeDepartId : 0,
            'ville_arrivee_id' => $villeArriveeId !== false ? (int) $villeArriveeId : 0,
            'date_depart' => $date !== false ? $date->format('Y-m-d H:i:s') : $input['date_depart'],
            'prix_place' => $prix !== false ? (int) $prix : 0,
            'vehicule_id' => $vehiculeId !== false ? (int) $vehiculeId : 0,
            'chauffeur_id' => $chauffeurId !== false ? (int) $chauffeurId : 0,
            'statut_code' => $input['statut'],
            'notes' => $input['notes'] !== '' ? $input['notes'] : null,
        ];

        return [$errors, $data];
    }

    private function renderForm(array $trajet, array $errors = [], ?int $id = null): void
    {
        $model = new TrajetModel(Flight::db());
        $this->render('trajet-form', [
            'page_title' => $id === null ? 'Nouveau trajet' : 'Modifier le trajet',
            'trajet' => $trajet,
            'errors' => $errors,
            'trajet_id' => $id,
            'vehicules' => $model->getVehicules(),
            'chauffeurs' => $model->getChauffeurs(),
            'villes' => $model->getVilles(),
            'statuts_disponibles' => array_column($model->getStatuts(), 'libelle', 'code'),
            'breadcrumbs' => [
                ['label' => 'Trajets', 'url' => '/trajets'],
                ['label' => $id === null ? 'Nouveau trajet' : 'Modifier le trajet'],
            ],
        ]);
    }
}
