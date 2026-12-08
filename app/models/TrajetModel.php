<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class TrajetModel
{
    private const SELECT_TRAJET = 'SELECT t.id, t.ville_depart_id, t.ville_arrivee_id,
                    vd.nom AS ville_depart, va.nom AS ville_arrivee, t.date_depart, t.prix,
                    t.statut, t.notes, t.cree_le, t.modifie_le,
                    v.id AS vehicule_id, v.immatriculation, v.marque, v.modele,
                    v.nombre_places AS capacite,
                    c.id AS chauffeur_id, c.nom_complet AS chauffeur_nom,
                    c.telephone AS chauffeur_telephone,
                    MAX(0, v.nombre_places - COALESCE((
                        SELECT SUM(r.nombre_places)
                        FROM reservations r
                        WHERE r.trajet_id = t.id AND r.statut != \'annulee\'
                    ), 0)) AS places_disponibles
             FROM trajets t
             INNER JOIN vehicules v ON v.id = t.vehicule_id
             INNER JOIN chauffeurs c ON c.id = t.chauffeur_id
             INNER JOIN villes vd ON vd.id = t.ville_depart_id
             INNER JOIN villes va ON va.id = t.ville_arrivee_id';

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(int $limit = PHP_INT_MAX, int $offset = 0, string $search = '', array $filters = []): array
    {
        $sql = self::SELECT_TRAJET;
        $conditions = [];
        $params = [];
        if ($search !== '') {
            $conditions[] = '(vd.nom LIKE :search
                      OR va.nom LIKE :search
                      OR t.statut LIKE :search
                      OR v.immatriculation LIKE :search
                      OR c.nom_complet LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if (!empty($filters['status'])) {
            $conditions[] = 't.statut = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['city_id'])) {
            $conditions[] = '(t.ville_depart_id = :city_id OR t.ville_arrivee_id = :city_id)';
            $params['city_id'] = (int) $filters['city_id'];
        }
        if (!empty($filters['vehicle_id'])) {
            $conditions[] = 't.vehicule_id = :vehicle_id';
            $params['vehicle_id'] = (int) $filters['vehicle_id'];
        }
        if (!empty($filters['departure_from'])) {
            $conditions[] = 't.date_depart >= :departure_from';
            $params['departure_from'] = $filters['departure_from'];
        }
        if (!empty($filters['departure_to'])) {
            $conditions[] = 'date(t.date_depart) <= :departure_to';
            $params['departure_to'] = $filters['departure_to'];
        }
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY t.date_depart DESC, t.id DESC LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        foreach ($params as $name => $value) {
            $isId = in_array($name, ['city_id', 'vehicle_id'], true);
            $stmt->bindValue(':' . $name, $value, $isId ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll(string $search = '', array $filters = []): int
    {
        $sql = 'SELECT COUNT(*) FROM trajets t
                INNER JOIN vehicules v ON v.id = t.vehicule_id
                INNER JOIN chauffeurs c ON c.id = t.chauffeur_id
                INNER JOIN villes vd ON vd.id = t.ville_depart_id
                INNER JOIN villes va ON va.id = t.ville_arrivee_id';
        $conditions = [];
        $params = [];
        if ($search !== '') {
            $conditions[] = '(vd.nom LIKE :search
                      OR va.nom LIKE :search
                      OR t.statut LIKE :search
                      OR v.immatriculation LIKE :search
                      OR c.nom_complet LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if (!empty($filters['status'])) {
            $conditions[] = 't.statut = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['city_id'])) {
            $conditions[] = '(t.ville_depart_id = :city_id OR t.ville_arrivee_id = :city_id)';
            $params['city_id'] = (int) $filters['city_id'];
        }
        if (!empty($filters['vehicle_id'])) {
            $conditions[] = 't.vehicule_id = :vehicle_id';
            $params['vehicle_id'] = (int) $filters['vehicle_id'];
        }
        if (!empty($filters['departure_from'])) {
            $conditions[] = 't.date_depart >= :departure_from';
            $params['departure_from'] = $filters['departure_from'];
        }
        if (!empty($filters['departure_to'])) {
            $conditions[] = 'date(t.date_depart) <= :departure_to';
            $params['departure_to'] = $filters['departure_to'];
        }
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $stmt = $this->db->prepare($sql);
        foreach ($params as $name => $value) {
            $isId = in_array($name, ['city_id', 'vehicle_id'], true);
            $stmt->bindValue(':' . $name, $value, $isId ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function getReservables(): array
    {
        $stmt = $this->db->query(
            self::SELECT_TRAJET . "
             WHERE t.statut = 'programme' AND t.date_depart >= datetime('now')
             GROUP BY t.id
             HAVING places_disponibles > 0
             ORDER BY t.date_depart ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT_TRAJET . ' WHERE t.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $trajet = $stmt->fetch(PDO::FETCH_ASSOC);

        return $trajet === false ? null : $trajet;
    }

    public function getVehicules(): array
    {
        $stmt = $this->db->query(
            'SELECT id, immatriculation, marque, modele, nombre_places
             FROM vehicules WHERE actif = 1 ORDER BY immatriculation'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getChauffeurs(): array
    {
        $stmt = $this->db->query(
            'SELECT id, nom_complet, numero_permis FROM chauffeurs WHERE actif = 1 ORDER BY nom_complet'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getVilles(): array
    {
        $stmt = $this->db->query('SELECT id, nom FROM villes ORDER BY nom');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getVehiculesUtilises(): array
    {
        $stmt = $this->db->query(
            'SELECT DISTINCT v.id, v.immatriculation
             FROM vehicules v INNER JOIN trajets t ON t.vehicule_id = v.id
             ORDER BY v.immatriculation'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function villeExiste(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM villes WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    public function vehiculeExiste(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM vehicules WHERE id = :id AND actif = 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    public function getVehiculeCapacite(int $id): ?int
    {
        $stmt = $this->db->prepare('SELECT nombre_places FROM vehicules WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $capacite = $stmt->fetchColumn();

        return $capacite === false ? null : (int) $capacite;
    }

    public function chauffeurExiste(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM chauffeurs WHERE id = :id AND actif = 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    public function countReservations(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM reservations WHERE trajet_id = :id');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM trajets WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO trajets
                (ville_depart_id, ville_arrivee_id, date_depart, prix, vehicule_id, chauffeur_id, statut, notes)
             VALUES
                (:ville_depart_id, :ville_arrivee_id, :date_depart, :prix, :vehicule_id, :chauffeur_id, :statut, :notes)'
        );
        $stmt->execute($data);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $data['id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE trajets SET
                ville_depart_id = :ville_depart_id,
                ville_arrivee_id = :ville_arrivee_id,
                date_depart = :date_depart,
                prix = :prix,
                vehicule_id = :vehicule_id,
                chauffeur_id = :chauffeur_id,
                statut = :statut,
                notes = :notes,
                modifie_le = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $stmt->execute($data);

        return $stmt->rowCount() > 0;
    }
}
