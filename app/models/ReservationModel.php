<?php

declare(strict_types=1);

namespace app\models;

use PDO;
use PDOStatement;
use Flight;

class ReservationModel
{
    public static function getAll(
        int $limit = PHP_INT_MAX,
        int $offset = 0,
        string $search = '',
        array $filters = [],
        ?int $ownerId = null,
        string $sort = 'reference',
        string $direction = 'desc'
    ): array {
        [$where, $params] = self::buildFilters($search, $filters, $ownerId);
        $sortColumns = [
            'reference' => 'r.reserve_le', 'itineraires' => 'itineraires', 'client' => 'c.nom_complet',
            'nombre_trajets' => 'nombre_trajets', 'montant' => 'r.montant_total', 'statut' => 'sr.libelle',
        ];
        $sortExpression = $sortColumns[$sort] ?? $sortColumns['reference'];
        $direction = strtolower($direction) === 'asc' ? 'ASC' : 'DESC';
        $sortOrder = $sort === 'nombre_trajets'
            ? 'nombre_trajets ' . $direction . ', nombre_places ' . $direction
            : $sortExpression . ' ' . $direction;
        $sql = 'SELECT r.id, r.reference, r.montant_total, r.statut_code AS statut,
                    sr.libelle AS statut_libelle, r.reserve_le, r.deleted_at, r.cree_par_utilisateur_id,
                    c.nom_complet AS client_nom, c.email AS client_email, c.telephone AS client_telephone,
                    u.nom_complet AS createur_nom,
                    COALESCE(SUM(lr.nombre_places), 0) AS nombre_places,
                    COUNT(DISTINCT lr.trajet_id) AS nombre_trajets,
                    GROUP_CONCAT(DISTINCT vd.nom || \' -> \' || va.nom) AS itineraires,
                    MIN(t.date_depart) AS premiere_date
             FROM reservations r
             INNER JOIN clients c ON c.id = r.client_id
             INNER JOIN utilisateurs u ON u.id = r.cree_par_utilisateur_id
             INNER JOIN statuts_reservation sr ON sr.code = r.statut_code
             LEFT JOIN lignes_reservation lr ON lr.reservation_id = r.id
             LEFT JOIN trajets t ON t.id = lr.trajet_id
             LEFT JOIN villes vd ON vd.id = t.ville_depart_id
             LEFT JOIN villes va ON va.id = t.ville_arrivee_id
             LEFT JOIN vehicules v ON v.id = t.vehicule_id'
             . $where .
             ' GROUP BY r.id ORDER BY ' . $sortOrder . ', r.id DESC LIMIT :limit OFFSET :offset';
        $stmt = self::db()->prepare($sql);
        self::bindFilters($stmt, $params);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function countAll(string $search = '', array $filters = [], ?int $ownerId = null): int
    {
        [$where, $params] = self::buildFilters($search, $filters, $ownerId);
        $sql = 'SELECT COUNT(DISTINCT r.id)
             FROM reservations r
             INNER JOIN clients c ON c.id = r.client_id
             INNER JOIN utilisateurs u ON u.id = r.cree_par_utilisateur_id
             INNER JOIN statuts_reservation sr ON sr.code = r.statut_code
             LEFT JOIN lignes_reservation lr ON lr.reservation_id = r.id
             LEFT JOIN trajets t ON t.id = lr.trajet_id
             LEFT JOIN villes vd ON vd.id = t.ville_depart_id
             LEFT JOIN villes va ON va.id = t.ville_arrivee_id
             LEFT JOIN vehicules v ON v.id = t.vehicule_id'
             . $where;
        $stmt = self::db()->prepare($sql);
        self::bindFilters($stmt, $params);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public static function getById(int $id, bool $includeDeleted = false): ?array
    {
        $sql = 'SELECT r.id, r.reference, r.client_id, r.cree_par_utilisateur_id,
                    r.montant_total, r.statut_code AS statut, sr.libelle AS statut_libelle,
                    r.reserve_le, r.deleted_at,
                    c.nom_complet AS client_nom, c.email AS client_email, c.telephone AS client_telephone,
                    u.nom_complet AS createur_nom
             FROM reservations r
             INNER JOIN clients c ON c.id = r.client_id
             INNER JOIN utilisateurs u ON u.id = r.cree_par_utilisateur_id
             INNER JOIN statuts_reservation sr ON sr.code = r.statut_code
             WHERE r.id = :id';
        if (!$includeDeleted) {
            $sql .= ' AND r.deleted_at IS NULL';
        }
        $stmt = self::db()->prepare($sql . ' LIMIT 1');
        $stmt->execute(['id' => $id]);
        $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
        return $reservation === false ? null : $reservation;
    }

    public static function getLines(int $reservationId): array
    {
        $stmt = self::db()->prepare(
            'SELECT lr.id, lr.reservation_id, lr.trajet_id, lr.nombre_places, lr.prix_unitaire,
                    t.date_depart, t.prix_place, t.statut_code AS trajet_statut, t.deleted_at AS trajet_supprime,
                    vd.nom AS ville_depart, va.nom AS ville_arrivee,
                    v.immatriculation, v.nombre_places AS capacite,
                    cv.libelle AS categorie_libelle
             FROM lignes_reservation lr
             INNER JOIN trajets t ON t.id = lr.trajet_id
             INNER JOIN villes vd ON vd.id = t.ville_depart_id
             INNER JOIN villes va ON va.id = t.ville_arrivee_id
             INNER JOIN vehicules v ON v.id = t.vehicule_id
             INNER JOIN categorie_vehicules cv ON cv.id = v.categorie_vehicule_id
             WHERE lr.reservation_id = :reservation_id
             ORDER BY lr.id'
        );
        $stmt->execute(['reservation_id' => $reservationId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getStatusHistory(int $reservationId): array
    {
        $stmt = self::db()->prepare(
            'SELECT h.ancien_statut_code, ancien.libelle AS ancien_statut_libelle,
                    h.nouveau_statut_code, nouveau.libelle AS nouveau_statut_libelle,
                    h.change_le, u.nom_complet AS utilisateur_nom
             FROM historique_statuts_reservation h
             INNER JOIN statuts_reservation ancien ON ancien.code = h.ancien_statut_code
             INNER JOIN statuts_reservation nouveau ON nouveau.code = h.nouveau_statut_code
             INNER JOIN utilisateurs u ON u.id = h.utilisateur_id
             WHERE h.reservation_id = :reservation_id
             ORDER BY h.change_le ASC, h.id ASC'
        );
        $stmt->execute(['reservation_id' => $reservationId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getByTrajetId(int $trajetId, ?int $ownerId = null): array
    {
        $sql = 'SELECT lr.id AS ligne_id, r.id, r.reference, lr.nombre_places, lr.prix_unitaire,
                    (lr.nombre_places * lr.prix_unitaire) AS montant_ligne,
                    r.statut_code AS statut, sr.libelle AS statut_libelle, r.reserve_le,
                    c.nom_complet AS client_nom, c.telephone AS client_telephone
             FROM lignes_reservation lr
             INNER JOIN reservations r ON r.id = lr.reservation_id
             INNER JOIN clients c ON c.id = r.client_id
             INNER JOIN statuts_reservation sr ON sr.code = r.statut_code
             WHERE lr.trajet_id = :trajet_id AND r.deleted_at IS NULL';
        $params = ['trajet_id' => $trajetId];
        if ($ownerId !== null) {
            $sql .= ' AND r.cree_par_utilisateur_id = :owner_id';
            $params['owner_id'] = $ownerId;
        }
        $sql .= ' ORDER BY r.reserve_le DESC, lr.id';
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getClientsForFilter(?int $ownerId = null): array
    {
        $sql = 'SELECT DISTINCT c.id, c.nom_complet
             FROM clients c INNER JOIN reservations r ON r.client_id = c.id
             WHERE r.deleted_at IS NULL';
        $params = [];
        if ($ownerId !== null) {
            $sql .= ' AND r.cree_par_utilisateur_id = :owner_id';
            $params['owner_id'] = $ownerId;
        }
        $sql .= ' ORDER BY c.nom_complet';
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getVehiculesForFilter(?int $ownerId = null): array
    {
        $sql = 'SELECT DISTINCT v.id, v.immatriculation
             FROM vehicules v
             INNER JOIN trajets t ON t.vehicule_id = v.id
             INNER JOIN lignes_reservation lr ON lr.trajet_id = t.id
             INNER JOIN reservations r ON r.id = lr.reservation_id
             WHERE r.deleted_at IS NULL';
        $params = [];
        if ($ownerId !== null) {
            $sql .= ' AND r.cree_par_utilisateur_id = :owner_id';
            $params['owner_id'] = $ownerId;
        }
        $sql .= ' ORDER BY v.immatriculation';
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getPlacesReservees(int $trajetId, ?int $excludedReservationId = null): int
    {
        $sql = "SELECT COALESCE(SUM(lr.nombre_places), 0)
                FROM lignes_reservation lr
                INNER JOIN reservations r ON r.id = lr.reservation_id
                WHERE lr.trajet_id = :trajet_id
                  AND r.deleted_at IS NULL
                  AND r.statut_code IN ('en_attente', 'confirmee')";
        $params = ['trajet_id' => $trajetId];
        if ($excludedReservationId !== null) {
            $sql .= ' AND r.id != :excluded_id';
            $params['excluded_id'] = $excludedReservationId;
        }
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function getStatuts(): array
    {
        return self::db()->query('SELECT code, libelle FROM statuts_reservation ORDER BY ordre')->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function statutExiste(string $code): bool
    {
        $stmt = self::db()->prepare('SELECT 1 FROM statuts_reservation WHERE code = :code');
        $stmt->execute(['code' => $code]);
        return $stmt->fetchColumn() !== false;
    }

    public static function clientExiste(int $id): bool
    {
        $stmt = self::db()->prepare('SELECT 1 FROM clients WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    public static function utilisateurExiste(int $id): bool
    {
        $stmt = self::db()->prepare('SELECT 1 FROM utilisateurs WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Regle de validation commune au formulaire web et a l'API.
     * Retourne un tableau champ => message, vide si tout est valide.
     * En mode partiel (PUT), seuls les champs presents sont verifies.
     */
    public static function valider(array $data, bool $partiel = false): array
    {
        $erreurs = [];
        $present = static function (string $champ) use ($data, $partiel): bool {
            return !$partiel || array_key_exists($champ, $data);
        };

        if ($present('client_id')) {
            $clientId = $data['client_id'] ?? null;
            if (
                $clientId === null
                || filter_var($clientId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
            ) {
                $erreurs['client_id'] = 'entier positif attendu';
            } elseif (!self::clientExiste((int) $clientId)) {
                $erreurs['client_id'] = 'client inexistant';
            }
        }

        if ($present('cree_par_utilisateur_id')) {
            $utilisateurId = $data['cree_par_utilisateur_id'] ?? null;
            if (
                $utilisateurId === null
                || filter_var($utilisateurId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
            ) {
                $erreurs['cree_par_utilisateur_id'] = 'entier positif attendu';
            } elseif (!self::utilisateurExiste((int) $utilisateurId)) {
                $erreurs['cree_par_utilisateur_id'] = 'utilisateur inexistant';
            }
        }

        if ($present('montant_total')) {
            $montant = $data['montant_total'] ?? 0;
            if (filter_var($montant, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
                $erreurs['montant_total'] = 'entier positif attendu';
            }
        }

        if ($present('statut_code')) {
            $statut = $data['statut_code'] ?? 'en_attente';
            if (!is_string($statut) || $statut === '' || !self::statutExiste($statut)) {
                $erreurs['statut_code'] = 'valeur inconnue';
            }
        }

        return $erreurs;
    }

    /**
     * Liste paginee et filtrable utilisee par l'API v2.
     * Sans argument, le comportement reste identique a getAll().
     */
    public static function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $filters = $statut !== null && $statut !== '' ? ['status' => $statut] : [];
        return self::getAll($limite ?? PHP_INT_MAX, max(0, $decalage), '', $filters);
    }

    public static function compter(?string $statut = null): int
    {
        $filters = $statut !== null && $statut !== '' ? ['status' => $statut] : [];
        return self::countAll('', $filters);
    }

    public static function create(array $data): int
    {
        $data['reference'] = self::generateReference();
        $data['montant_total'] ??= 0;
        $data['statut_code'] ??= 'en_attente';
        $stmt = self::db()->prepare(
            'INSERT INTO reservations
                (reference, client_id, cree_par_utilisateur_id, montant_total, statut_code)
             VALUES
                (:reference, :client_id, :cree_par_utilisateur_id, :montant_total, :statut_code)'
        );
        $stmt->execute([
            'reference' => $data['reference'],
            'client_id' => $data['client_id'],
            'cree_par_utilisateur_id' => $data['cree_par_utilisateur_id'],
            'montant_total' => $data['montant_total'],
            'statut_code' => $data['statut_code'],
        ]);
        return (int) self::db()->lastInsertId();
    }

    public static function createAll(array $data, array $lines): int
    {
        $id = self::create($data);
        self::insertLines($id, $lines);
        return $id;
    }

    public static function update(int $id, array $data, array $lines, int $userId): bool
    {
        $current = self::getById($id, true);
        if ($current === null) {
            return false;
        }

        $data['id'] = $id;
        $stmt = self::db()->prepare(
            'UPDATE reservations SET
                montant_total = :montant_total,
                statut_code = :statut_code
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data);

        if ($current['statut'] !== $data['statut_code']) {
            $history = self::db()->prepare(
                'INSERT INTO historique_statuts_reservation
                    (reservation_id, ancien_statut_code, nouveau_statut_code, utilisateur_id)
                 VALUES (:reservation_id, :ancien_statut_code, :nouveau_statut_code, :utilisateur_id)'
            );
            $history->execute([
                'reservation_id' => $id,
                'ancien_statut_code' => $current['statut'],
                'nouveau_statut_code' => $data['statut_code'],
                'utilisateur_id' => $userId,
            ]);
        }

        self::db()->prepare('DELETE FROM lignes_reservation WHERE reservation_id = :id')->execute(['id' => $id]);
        self::insertLines($id, $lines);
        return true;
    }

    public static function modifier(int $id, array $data): bool
    {
        $current = self::getById($id);
        if ($current === null) {
            return false;
        }

        $updates = [];
        $params = ['id' => $id];
        if (array_key_exists('montant_total', $data)) {
            $updates[] = 'montant_total = :montant_total';
            $params['montant_total'] = $data['montant_total'];
        }
        if (array_key_exists('statut_code', $data)) {
            $updates[] = 'statut_code = :statut_code';
            $params['statut_code'] = $data['statut_code'];
        }
        if (array_key_exists('client_id', $data)) {
            $updates[] = 'client_id = :client_id';
            $params['client_id'] = (int) $data['client_id'];
        }
        if ($updates === []) {
            return false;
        }

        self::db()->prepare(
            'UPDATE reservations SET ' . implode(', ', $updates) . ' WHERE id = :id AND deleted_at IS NULL'
        )->execute($params);

        if (isset($data['statut_code']) && $current['statut'] !== $data['statut_code']) {
            self::db()->prepare(
                'INSERT INTO historique_statuts_reservation
                    (reservation_id, ancien_statut_code, nouveau_statut_code, utilisateur_id)
                 VALUES (:reservation_id, :ancien_statut_code, :nouveau_statut_code, :utilisateur_id)'
            )->execute([
                'reservation_id' => $id,
                'ancien_statut_code' => $current['statut'],
                'nouveau_statut_code' => $data['statut_code'],
                'utilisateur_id' => $current['cree_par_utilisateur_id'],
            ]);
        }

        return true;
    }

    public static function softDelete(int $id): bool
    {
        $stmt = self::db()->prepare(
            'UPDATE reservations SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public static function hardDelete(int $id): bool
    {
        $db = self::db();
        $ownsTransaction = !$db->inTransaction();
        if ($ownsTransaction) {
            $db->beginTransaction();
        }

        try {
            $db->prepare('DELETE FROM historique_statuts_reservation WHERE reservation_id = :id')
                ->execute(['id' => $id]);
            $stmt = $db->prepare('DELETE FROM reservations WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $deleted = $stmt->rowCount() > 0;

            if ($ownsTransaction) {
                $db->commit();
            }

            return $deleted;
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    private static function insertLines(int $reservationId, array $lines): void
    {
        $stmt = self::db()->prepare(
            'INSERT INTO lignes_reservation (reservation_id, trajet_id, nombre_places, prix_unitaire)
             VALUES (:reservation_id, :trajet_id, :nombre_places, :prix_unitaire)'
        );
        foreach ($lines as $line) {
            $stmt->execute([
                'reservation_id' => $reservationId,
                'trajet_id' => $line['trajet_id'],
                'nombre_places' => $line['nombre_places'],
                'prix_unitaire' => $line['prix_unitaire'],
            ]);
        }
    }

    private static function buildFilters(string $search, array $filters, ?int $ownerId): array
    {
        $conditions = ['r.deleted_at IS NULL'];
        $params = [];
        if ($ownerId !== null) {
            $conditions[] = 'r.cree_par_utilisateur_id = :owner_id';
            $params['owner_id'] = $ownerId;
        }
        if ($search !== '') {
            $conditions[] = '(r.reference LIKE :search OR c.nom_complet LIKE :search
                       OR c.email LIKE :search OR c.telephone LIKE :search
                       OR vd.nom LIKE :search OR va.nom LIKE :search OR sr.libelle LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'r.statut_code = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['client_id'])) {
            $conditions[] = 'r.client_id = :client_id';
            $params['client_id'] = (int) $filters['client_id'];
        }
        if (!empty($filters['vehicle_id'])) {
            $conditions[] = 't.vehicule_id = :vehicle_id';
            $params['vehicle_id'] = (int) $filters['vehicle_id'];
        }
        if (!empty($filters['category_id'])) {
            $conditions[] = 'v.categorie_vehicule_id = :category_id';
            $params['category_id'] = (int) $filters['category_id'];
        }
        if (!empty($filters['reserved_from'])) {
            $conditions[] = 'r.reserve_le >= :reserved_from';
            $params['reserved_from'] = $filters['reserved_from'];
        }
        if (!empty($filters['reserved_to'])) {
            $conditions[] = 'r.reserve_le < date(:reserved_to, \'+1 day\')';
            $params['reserved_to'] = $filters['reserved_to'];
        }
        return [' WHERE ' . implode(' AND ', $conditions), $params];
    }

    private static function bindFilters(PDOStatement $stmt, array $params): void
    {
        foreach ($params as $name => $value) {
            $isId = in_array($name, ['owner_id', 'client_id', 'vehicle_id', 'category_id'], true);
            $stmt->bindValue(':' . $name, $value, $isId ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }

    private static function generateReference(): string
    {
        return 'TB-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    private static function db(): PDO
    {
        return Flight::db();
    }
}
