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

    public function getAll(int $limit = PHP_INT_MAX, int $offset = 0, string $search = ''): array
    {
        $sql = 'SELECT r.id, r.reference, r.nombre_places, r.montant_total, r.statut, r.reserve_le,
                    c.nom_complet AS client_nom, c.email AS client_email, c.telephone AS client_telephone,
                    t.id AS trajet_id, t.ville_depart, t.ville_arrivee, t.date_depart
             FROM reservations r
             INNER JOIN clients c ON c.id = r.client_id
             INNER JOIN trajets t ON t.id = r.trajet_id';
        if ($search !== '') {
            $sql .= ' WHERE r.reference LIKE :search
                      OR c.nom_complet LIKE :search
                      OR c.email LIKE :search
                      OR c.telephone LIKE :search
                      OR t.ville_depart LIKE :search
                      OR t.ville_arrivee LIKE :search
                      OR r.statut LIKE :search';
        }
        $sql .= ' ORDER BY r.reserve_le DESC, r.id DESC LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        if ($search !== '') {
            $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll(string $search = ''): int
    {
        $sql = 'SELECT COUNT(*) FROM reservations r
                INNER JOIN clients c ON c.id = r.client_id
                INNER JOIN trajets t ON t.id = r.trajet_id';
        if ($search !== '') {
            $sql .= ' WHERE r.reference LIKE :search
                      OR c.nom_complet LIKE :search
                      OR c.email LIKE :search
                      OR c.telephone LIKE :search
                      OR t.ville_depart LIKE :search
                      OR t.ville_arrivee LIKE :search
                      OR r.statut LIKE :search';
        }
        $stmt = $this->db->prepare($sql);
        if ($search !== '') {
            $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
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
                    t.ville_depart, t.ville_arrivee, t.date_depart
             FROM reservations r
             INNER JOIN clients c ON c.id = r.client_id
             INNER JOIN trajets t ON t.id = r.trajet_id
             WHERE r.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

        return $reservation === false ? null : $reservation;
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
