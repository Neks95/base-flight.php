<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class ReservationModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(int $limit = PHP_INT_MAX, int $offset = 0, string $search = '', array $filters = []): array
    {
        $sql = 'SELECT r.id, r.reference, r.nombre_places, r.montant_total, r.statut, r.reserve_le,
                    c.nom_complet AS client_nom, c.email AS client_email, c.telephone AS client_telephone,
                    t.id AS trajet_id, vd.nom AS ville_depart, va.nom AS ville_arrivee, t.date_depart
             FROM reservations r
             INNER JOIN clients c ON c.id = r.client_id
             INNER JOIN trajets t ON t.id = r.trajet_id
             INNER JOIN villes vd ON vd.id = t.ville_depart_id
             INNER JOIN villes va ON va.id = t.ville_arrivee_id';
        $conditions = [];
        $params = [];
        if ($search !== '') {
            $conditions[] = '(r.reference LIKE :search
                      OR c.nom_complet LIKE :search
                      OR c.email LIKE :search
                      OR c.telephone LIKE :search
                      OR vd.nom LIKE :search
                      OR va.nom LIKE :search
                      OR r.statut LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'r.statut = :status';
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
        if (!empty($filters['reserved_from'])) {
            $conditions[] = 'r.reserve_le >= :reserved_from';
            $params['reserved_from'] = $filters['reserved_from'];
        }
        if (!empty($filters['reserved_to'])) {
            $conditions[] = 'r.reserve_le < date(:reserved_to, \'+1 day\')';
            $params['reserved_to'] = $filters['reserved_to'];
        }
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY r.reserve_le DESC, r.id DESC LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        foreach ($params as $name => $value) {
            $isId = in_array($name, ['client_id', 'vehicle_id'], true);
            $stmt->bindValue(':' . $name, $value, $isId ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll(string $search = '', array $filters = []): int
    {
        $sql = 'SELECT COUNT(*) FROM reservations r
                INNER JOIN clients c ON c.id = r.client_id
                INNER JOIN trajets t ON t.id = r.trajet_id
                INNER JOIN villes vd ON vd.id = t.ville_depart_id
                INNER JOIN villes va ON va.id = t.ville_arrivee_id';
        $conditions = [];
        $params = [];
        if ($search !== '') {
            $conditions[] = '(r.reference LIKE :search
                      OR c.nom_complet LIKE :search
                      OR c.email LIKE :search
                      OR c.telephone LIKE :search
                      OR vd.nom LIKE :search
                      OR va.nom LIKE :search
                      OR r.statut LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if (!empty($filters['status'])) {
            $conditions[] = 'r.statut = :status';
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
        if (!empty($filters['reserved_from'])) {
            $conditions[] = 'r.reserve_le >= :reserved_from';
            $params['reserved_from'] = $filters['reserved_from'];
        }
        if (!empty($filters['reserved_to'])) {
            $conditions[] = 'r.reserve_le < date(:reserved_to, \'+1 day\')';
            $params['reserved_to'] = $filters['reserved_to'];
        }
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $stmt = $this->db->prepare($sql);
        foreach ($params as $name => $value) {
            $isId = in_array($name, ['client_id', 'vehicle_id'], true);
            $stmt->bindValue(':' . $name, $value, $isId ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.reference, r.trajet_id, r.client_id, r.nombre_places,
                    r.montant_total, r.statut, r.reserve_le,
                    c.nom_complet AS client_nom, c.email AS client_email, c.telephone AS client_telephone,
                    vd.nom AS ville_depart, va.nom AS ville_arrivee, t.date_depart
             FROM reservations r
             INNER JOIN clients c ON c.id = r.client_id
             INNER JOIN trajets t ON t.id = r.trajet_id
             INNER JOIN villes vd ON vd.id = t.ville_depart_id
             INNER JOIN villes va ON va.id = t.ville_arrivee_id
             WHERE r.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

        return $reservation === false ? null : $reservation;
    }

    public function getClientsForFilter(): array
    {
        $stmt = $this->db->query(
            'SELECT DISTINCT c.id, c.nom_complet
             FROM clients c INNER JOIN reservations r ON r.client_id = c.id
             ORDER BY c.nom_complet'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getVehiculesForFilter(): array
    {
        $stmt = $this->db->query(
            'SELECT DISTINCT v.id, v.immatriculation
             FROM vehicules v
             INNER JOIN trajets t ON t.vehicule_id = v.id
             INNER JOIN reservations r ON r.trajet_id = t.id
             ORDER BY v.immatriculation'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByTrajetId(int $trajetId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.reference, r.nombre_places, r.montant_total, r.statut, r.reserve_le,
                    c.nom_complet AS client_nom, c.telephone AS client_telephone
             FROM reservations r
             INNER JOIN clients c ON c.id = r.client_id
             WHERE r.trajet_id = :trajet_id
             ORDER BY r.reserve_le DESC'
        );
        $stmt->execute(['trajet_id' => $trajetId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPlacesReservees(int $trajetId, ?int $excludedReservationId = null): int
    {
        $sql = "SELECT COALESCE(SUM(nombre_places), 0) FROM reservations
                WHERE trajet_id = :trajet_id AND statut != 'annulee'";
        $params = ['trajet_id' => $trajetId];
        if ($excludedReservationId !== null) {
            $sql .= ' AND id != :excluded_id';
            $params['excluded_id'] = $excludedReservationId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM reservations WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function create(array $data): int
    {
        $data['reference'] = $this->generateReference();
        $stmt = $this->db->prepare(
            'INSERT INTO reservations
                (reference, trajet_id, client_id, nombre_places, montant_total, statut)
             VALUES
                (:reference, :trajet_id, :client_id, :nombre_places, :montant_total, :statut)'
        );
        $stmt->execute($data);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $data['id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE reservations SET
                trajet_id = :trajet_id,
                nombre_places = :nombre_places,
                montant_total = :montant_total,
                statut = :statut
             WHERE id = :id'
        );
        $stmt->execute($data);

        return $stmt->rowCount() > 0;
    }

    private function generateReference(): string
    {
        return 'TB-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }
}
