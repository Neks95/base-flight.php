<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLogModel;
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

        $ownerId = $this->isManager() ? null : (int) $_SESSION['user_id'];
        $search = $this->searchTerm();
        $clients = ReservationModel::getClientsForFilter($ownerId);
        $vehicles = ReservationModel::getVehiculesForFilter($ownerId);
        $statuts = ReservationModel::getStatuts();
        $categories = (new TrajetModel(Flight::db()))->getCategories();
        $filters = [
            'status' => $this->filterValue('status', array_column($statuts, 'code')),
            'client_id' => $this->filterValue('client_id', array_map('strval', array_column($clients, 'id'))),
            'vehicle_id' => $this->filterValue('vehicle_id', array_map('strval', array_column($vehicles, 'id'))),
            'category_id' => $this->filterValue('category_id', array_map('strval', array_column($categories, 'id'))),
            'reserved_from' => $this->dateFilterValue('reserved_from'),
            'reserved_to' => $this->dateFilterValue('reserved_to'),
        ];
        $sorting = $this->sortData([
            'reference' => 'Référence', 'itineraires' => 'Itinéraires', 'client' => 'Client',
            'nombre_trajets' => 'Lignes / places', 'montant' => 'Montant', 'statut' => 'Statut',
        ], 'reference', 'desc');
        $pagination = $this->paginationData(ReservationModel::countAll($search, $filters, $ownerId));
        $this->render('reservations', [
            'page_title' => 'Réservations',
            'reservations' => ReservationModel::getAll($pagination['page_size'], $pagination['offset'], $search, $filters, $ownerId, $sorting['sort'], $sorting['direction']),
            'pagination' => $pagination,
            'search' => $search,
            'filters' => $filters,
            'sort' => $sorting['sort'], 'dir' => $sorting['direction'], 'sort_fields' => $sorting['sort_fields'],
            'filter_fields' => [
                'status' => ['label' => 'Statut', 'options' => array_column($statuts, 'libelle', 'code')],
                'client_id' => ['label' => 'Client', 'options' => array_column($clients, 'nom_complet', 'id')],
                'vehicle_id' => ['label' => 'Véhicule', 'options' => array_column($vehicles, 'immatriculation', 'id')],
                'category_id' => ['label' => 'Catégorie', 'options' => array_column($categories, 'libelle', 'id')],
                'reserved_from' => ['label' => 'Réservée à partir du', 'type' => 'date'],
                'reserved_to' => ['label' => 'Réservée jusqu’au', 'type' => 'date'],
            ],
        ]);
    }

    public function show(string $id): void
    {
        if (!$this->requireAuth()) {
            return;
        }
        $reservation = ReservationModel::getById((int) $id);
        if ($reservation === null) {
            ErrorController::notFound('La réservation demandée est introuvable.');
            return;
        }
        if (!$this->authorize($reservation)) {
            return;
        }

        $this->render('reservation-details', [
            'page_title' => $reservation['reference'],
            'reservation' => $reservation,
            'lignes' => ReservationModel::getLines((int) $id),
            'historique_statuts' => ReservationModel::getStatusHistory((int) $id),
            'can_modify' => $this->canModify($reservation),
            'breadcrumbs' => [
                ['label' => 'Réservations', 'url' => '/reservations'],
                ['label' => $reservation['reference']],
            ],
        ]);
    }

    public function create(): void
    {
        if (!$this->requireAuth()) {
            return;
        }
        $query = Flight::app()->request()->query;
        $selected = trim((string) ($query->trajet_id ?? ''));
        $this->renderForm([
            'nom_complet' => '',
            'email' => '',
            'telephone' => '',
            'statut' => 'en_attente',
            'lignes' => [
                ['trajet_id' => $selected, 'nombre_places' => '1'],
                ['trajet_id' => '', 'nombre_places' => '1'],
            ],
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
        if (!$this->requireAuth()) {
            return;
        }
        $reservation = ReservationModel::getById((int) $id);
        if ($reservation === null) {
            ErrorController::notFound('La réservation demandée est introuvable.');
            return;
        }
        if (!$this->authorize($reservation, true)) {
            return;
        }

        $lines = [];
        foreach (ReservationModel::getLines((int) $id) as $line) {
            $lines[] = [
                'trajet_id' => (string) $line['trajet_id'],
                'nombre_places' => (string) $line['nombre_places'],
            ];
        }
        $lines[] = ['trajet_id' => '', 'nombre_places' => '1'];
        $this->renderForm([
            'nom_complet' => $reservation['client_nom'],
            'email' => $reservation['client_email'],
            'telephone' => $reservation['client_telephone'],
            'statut' => $reservation['statut'],
            'lignes' => $lines,
        ], [], $reservation);
    }

    public function update(string $id): void
    {
        if (!$this->requireAuth()) {
            return;
        }
        $reservation = ReservationModel::getById((int) $id);
        if ($reservation === null) {
            ErrorController::notFound('La réservation demandée est introuvable.');
            return;
        }
        if (!$this->authorize($reservation, true) || !$this->verifyCsrf()) {
            return;
        }
        $this->save($reservation);
    }

    public function confirmDelete(string $id): void
    {
        if (!$this->requireAuth()) {
            return;
        }
        $reservation = ReservationModel::getById((int) $id);
        if ($reservation === null) {
            ErrorController::notFound('La réservation demandée est introuvable.');
            return;
        }
        if (!$this->authorize($reservation, true)) {
            return;
        }
        $this->render('reservation-supprimer', [
            'page_title' => 'Supprimer la réservation',
            'reservation' => $reservation,
            'lignes' => ReservationModel::getLines((int) $id),
            'breadcrumbs' => [
                ['label' => 'Réservations', 'url' => '/reservations'],
                ['label' => $reservation['reference'], 'url' => '/reservations/' . (int) $id],
                ['label' => 'Supprimer'],
            ],
        ]);
    }

    public function delete(string $id): void
    {
        if (!$this->requireAuth()) {
            return;
        }
        $reservation = ReservationModel::getById((int) $id);
        if ($reservation === null) {
            ErrorController::notFound('La réservation demandée est introuvable.');
            return;
        }
        if (!$this->authorize($reservation, true) || !$this->verifyCsrf()) {
            return;
        }
        if (!$this->confirmationReceived()) {
            $this->render('reservation-supprimer', [
                'page_title' => 'Supprimer la réservation',
                'reservation' => $reservation,
                'lignes' => ReservationModel::getLines((int) $id),
                'error' => 'Cochez la case de confirmation avant de supprimer.',
            ]);
            return;
        }

        try {
            ReservationModel::softDelete((int) $id);
            (new AuditLogModel(Flight::db()))->log(
                (int) $_SESSION['user_id'],
                'reservation_delete',
                'reservations',
                (int) $id,
                'Suppression logique de la réservation : ' . $reservation['reference'],
                $_SERVER['REMOTE_ADDR'] ?? null
            );
            $this->addFlash('success', 'La réservation a été supprimée logiquement et ses places sont libérées.');
        } catch (Throwable $exception) {
            $this->addFlash('danger', 'La réservation n’a pas pu être supprimée. Veuillez réessayer.');
        }
        Flight::app()->redirect('/reservations');
    }

    public function hardDelete(string $id): void
    {
        if (!$this->requireAdministrator()) {
            return;
        }
        $reservation = ReservationModel::getById((int) $id, true);
        if ($reservation === null) {
            ErrorController::notFound('La réservation demandée est introuvable.');
            return;
        }
        if (!$this->verifyCsrf()) {
            return;
        }
        if (!$this->confirmationReceived()) {
            $this->addFlash('danger', 'La confirmation est obligatoire pour une suppression définitive.');
            Flight::app()->redirect('/reservations');
            return;
        }

        try {
            ReservationModel::hardDelete((int) $id);
            (new AuditLogModel(Flight::db()))->log(
                (int) $_SESSION['user_id'],
                'reservation_delete_permanent',
                'reservations',
                (int) $id,
                'Suppression définitive de la réservation : ' . $reservation['reference'],
                $_SERVER['REMOTE_ADDR'] ?? null
            );
            $this->addFlash('success', 'La réservation et ses lignes ont été supprimées définitivement.');
        } catch (Throwable $exception) {
            $this->addFlash('danger', 'La suppression définitive a échoué.');
        }
        Flight::app()->redirect('/reservations');
    }

    private function save(?array $existing = null): void
    {
        $db = Flight::db();
        $trajetModel = new TrajetModel($db);
        $input = $this->readFormInput();
        $errors = [];
        $transactionActive = false;

        try {
            $db->exec('BEGIN IMMEDIATE');
            $transactionActive = true;
            [$errors, $data, $lines] = $this->validate($input, $trajetModel, $existing);

            if (empty($errors)) {
                if ($existing === null) {
                    $data['client_id'] = (new ClientModel($db))->createOrUpdate([
                        'nom_complet' => $input['nom_complet'],
                        'email' => $input['email'],
                        'telephone' => $input['telephone'],
                    ]);
                    $data['cree_par_utilisateur_id'] = (int) $_SESSION['user_id'];
                }

                // Meme regle de validation que l'API (definie dans le modele).
                foreach (ReservationModel::valider($data, $existing !== null) as $champ => $message) {
                    $errors[$champ] = ucfirst(str_replace('_', ' ', $champ)) . ' : ' . $message;
                }
            }

            if (empty($errors)) {
                if ($existing === null) {
                    $id = ReservationModel::createAll($data, $lines);
                    $message = 'La réservation a été créée avec succès.';
                } else {
                    $id = (int) $existing['id'];
                    ReservationModel::update($id, $data, $lines, (int) $_SESSION['user_id']);
                    $message = 'La réservation a été modifiée avec succès.';
                }
                $db->exec('COMMIT');
                $transactionActive = false;
                $this->addFlash('success', $message);
                Flight::app()->redirect('/reservations/' . $id);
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
            $errors['global'] = strpos($exception->getMessage(), 'CAPACITE_RESERVATION_DEPASSEE') !== false
                ? 'Les places demandées viennent d’être réservées. Veuillez réduire une ligne.'
                : 'La réservation n’a pas pu être enregistrée. Veuillez réessayer.';
        }

        $this->renderForm($input, $errors, $existing);
    }

    private function readFormInput(): array
    {
        $raw = Flight::app()->request()->data->getData();
        $rawLines = $raw['lignes'] ?? [];
        if (!is_array($rawLines)) {
            $rawLines = [];
        }
        $lines = [];
        foreach ($rawLines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $lines[] = [
                'trajet_id' => trim((string) ($line['trajet_id'] ?? '')),
                'nombre_places' => trim((string) ($line['nombre_places'] ?? '')),
            ];
        }
        return [
            'nom_complet' => trim((string) ($raw['nom_complet'] ?? '')),
            'email' => trim((string) ($raw['email'] ?? '')),
            'telephone' => trim((string) ($raw['telephone'] ?? '')),
            'statut' => trim((string) ($raw['statut'] ?? 'en_attente')),
            'lignes' => $lines,
        ];
    }

    private function validate(
        array $input,
        TrajetModel $trajetModel,
        ?array $existing
    ): array {
        $errors = [];
        $lineErrors = [];
        $lines = [];
        $seenTrips = [];
        $total = 0;
        $existingTripIds = [];
        $existingPrices = [];
        if ($existing !== null) {
            foreach (ReservationModel::getLines((int) $existing['id']) as $existingLine) {
                $tripId = (int) $existingLine['trajet_id'];
                $existingTripIds[] = $tripId;
                $existingPrices[$tripId] = (int) $existingLine['prix_unitaire'];
            }
        }

        foreach ($input['lignes'] as $index => $line) {
            $rawId = $line['trajet_id'];
            $rawPlaces = $line['nombre_places'];
            if ($rawId === '') {
                if ($rawPlaces !== '' && (int) $rawPlaces > 1) {
                    $lineErrors[$index]['trajet_id'] = 'Sélectionnez un trajet pour cette ligne.';
                }
                continue;
            }

            $trajetId = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $trajet = $trajetId !== false ? $trajetModel->getById((int) $trajetId, $existing !== null) : null;
            $places = filter_var($rawPlaces, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if ($trajet === null) {
                $lineErrors[$index]['trajet_id'] = 'Sélectionnez un trajet valide.';
            } else {
                $sameTrip = in_array((int) $trajet['id'], $existingTripIds, true);
                if (!$sameTrip && ($trajet['deleted_at'] !== null || $trajet['statut'] !== 'programme' || strtotime($trajet['date_depart']) < time())) {
                    $lineErrors[$index]['trajet_id'] = 'Ce trajet n’est plus ouvert aux réservations.';
                }
                if (isset($seenTrips[(int) $trajet['id']])) {
                    $lineErrors[$index]['trajet_id'] = 'Ce trajet est déjà présent dans une autre ligne.';
                }
                $seenTrips[(int) $trajet['id']] = true;
            }
            if ($places === false) {
                $lineErrors[$index]['nombre_places'] = 'Saisissez un entier supérieur à zéro.';
            }

            if ($trajet !== null && $places !== false && !isset($lineErrors[$index]['trajet_id'])) {
                $excludedId = $existing !== null ? (int) $existing['id'] : null;
                $reserved = ReservationModel::getPlacesReservees((int) $trajet['id'], $excludedId);
                $available = (int) $trajet['capacite'] - $reserved;
                if ((int) $places > $available) {
                    $lineErrors[$index]['nombre_places'] = 'Il reste ' . max(0, $available) . ' place(s) sur ce trajet.';
                }
            }

            if (empty($lineErrors[$index]) && $trajet !== null && $places !== false) {
                $tripId = (int) $trajet['id'];
                $unitPrice = $existingPrices[$tripId] ?? (int) $trajet['prix'];
                $lines[] = [
                    'trajet_id' => $tripId,
                    'nombre_places' => (int) $places,
                    'prix_unitaire' => $unitPrice,
                ];
                $total += $unitPrice * (int) $places;
            }
        }

        if ($lines === []) {
            $errors['global'] = 'Ajoutez au moins une ligne valide avec un trajet et un nombre de places.';
        }
        if ($lineErrors !== []) {
            $errors['lignes'] = $lineErrors;
        }

        $statut = $this->isManager() ? $input['statut'] : ($existing['statut'] ?? 'en_attente');
        if (!ReservationModel::statutExiste($statut)) {
            $errors['statut'] = 'Sélectionnez un statut valide.';
        }
        if ($existing !== null && $statut !== $existing['statut']) {
            $transitions = [
                'en_attente' => ['confirmee', 'annulee'],
                'confirmee' => ['terminee', 'annulee'],
                'terminee' => [],
                'annulee' => [],
            ];
            if (!in_array($statut, $transitions[$existing['statut']] ?? [], true)) {
                $errors['statut'] = 'Cette transition de statut n’est pas autorisée.';
            }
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

        return [$errors, ['montant_total' => $total, 'statut_code' => $statut], $lines];
    }

    private function renderForm(array $input, array $errors = [], ?array $reservation = null): void
    {
        $trajetModel = new TrajetModel(Flight::db());
        $trajets = $trajetModel->getReservables();
        $ids = array_map('intval', array_column($trajets, 'id'));
        foreach (($input['lignes'] ?? []) as $line) {
            $selectedId = (int) ($line['trajet_id'] ?? 0);
            if ($selectedId > 0 && !in_array($selectedId, $ids, true)) {
                $selected = $trajetModel->getById($selectedId, true);
                if ($selected !== null) {
                    $trajets[] = $selected;
                    $ids[] = $selectedId;
                }
            }
        }

        $this->render('reservation-form', [
            'page_title' => $reservation === null ? 'Nouvelle réservation' : 'Modifier la réservation',
            'input' => $input,
            'errors' => $errors,
            'reservation' => $reservation,
            'trajets' => $trajets,
            'statuts_disponibles' => array_column(ReservationModel::getStatuts(), 'libelle', 'code'),
            'breadcrumbs' => [
                ['label' => 'Réservations', 'url' => '/reservations'],
                ['label' => $reservation === null ? 'Nouvelle réservation' : $reservation['reference']],
            ],
        ]);
    }

    private function authorize(array $reservation, bool $write = false): bool
    {
        if ($this->isManager() || (int) $reservation['cree_par_utilisateur_id'] === (int) $_SESSION['user_id']) {
            if (!$write || $this->isManager() || $reservation['statut'] === 'en_attente') {
                return true;
            }
        }
        Flight::response()->status(403);
        $this->render('403', ['page_title' => 'Accès refusé']);
        return false;
    }

    private function canModify(array $reservation): bool
    {
        return $this->isManager()
            || ((int) $reservation['cree_par_utilisateur_id'] === (int) $_SESSION['user_id']
                && $reservation['statut'] === 'en_attente');
    }

    private function confirmationReceived(): bool
    {
        return (string) (Flight::app()->request()->data->confirmation ?? '') === '1';
    }
}
