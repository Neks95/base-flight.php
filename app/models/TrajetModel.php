<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class TrajetModel
{
    private const SELECT_TRAJET = 'SELECT t.id, t.ville_depart_id, t.ville_arrivee_id,
                    vd.nom AS ville_depart, va.nom AS ville_arrivee, t.date_depart,
                    t.prix_place AS prix, t.statut_code AS statut, st.libelle AS statut_libelle,
                    t.notes, t.cree_le, t.modifie_le, t.deleted_at,
                    v.id AS vehicule_id, v.immatriculation, v.marque, v.modele,
                    v.nombre_places AS capacite,
                    cv.id AS categorie_id, cv.code AS categorie_code, cv.libelle AS categorie_libelle,
                    c.id AS chauffeur_id, c.nom_complet AS chauffeur_nom,
                    c.telephone AS chauffeur_telephone,
                    MAX(0, v.nombre_places - COALESCE((
                        SELECT SUM(lr.nombre_places)
                        FROM lignes_reservation lr
                        INNER JOIN reservations r ON r.id = lr.reservation_id
                        WHERE lr.trajet_id = t.id
                          AND r.deleted_at IS NULL
                          AND r.statut_code IN (\'en_attente\', \'confirmee\')
                    ), 0)) AS places_disponibles
             FROM trajets t
             INNER JOIN vehicules v ON v.id = t.vehicule_id
             INNER JOIN categorie_vehicules cv ON cv.id = v.categorie_vehicule_id
             INNER JOIN chauffeurs c ON c.id = t.chauffeur_id
             INNER JOIN villes vd ON vd.id = t.ville_depart_id
             INNER JOIN villes va ON va.id = t.ville_arrivee_id
             INNER JOIN statuts_trajet st ON st.code = t.statut_code';

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(int $limit = PHP_INT_MAX, int $offset = 0, string $search = '', array $filters = [], string $sort = 'date_depart', string $direction = 'desc'): array
    {
        [$where, $params] = $this->buildFilters($search, $filters);
        $sortColumns = [
            'itineraire' => 'vd.nom', 'date_depart' => 't.date_depart', 'vehicule' => 'v.immatriculation',
            'places' => 'places_disponibles', 'prix' => 't.prix_place', 'statut' => 'st.libelle',
        ];
        $sortExpression = $sortColumns[$sort] ?? $sortColumns['date_depart'];
        $direction = strtolower($direction) === 'asc' ? 'ASC' : 'DESC';
        $sql = self::SELECT_TRAJET . $where . ' ORDER BY ' . $sortExpression . ' ' . $direction . ', t.id DESC LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        $this->bindFilters($stmt, $params);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll(string $search = '', array $filters = []): int
    {
        $sql = 'SELECT COUNT(*) FROM trajets t
                INNER JOIN vehicules v ON v.id = t.vehicule_id
                INNER JOIN categorie_vehicules cv ON cv.id = v.categorie_vehicule_id
                INNER JOIN chauffeurs c ON c.id = t.chauffeur_id
                INNER JOIN villes vd ON vd.id = t.ville_depart_id
                INNER JOIN villes va ON va.id = t.ville_arrivee_id
                INNER JOIN statuts_trajet st ON st.code = t.statut_code';
        [$where, $params] = $this->buildFilters($search, $filters);
        $stmt = $this->db->prepare($sql . $where);
        $this->bindFilters($stmt, $params);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function getReservables(): array
    {
        $stmt = $this->db->query(
            self::SELECT_TRAJET . "
             WHERE t.deleted_at IS NULL AND t.statut_code = 'programme' AND t.date_depart >= datetime('now')
             GROUP BY t.id
             HAVING places_disponibles > 0
             ORDER BY t.date_depart ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id, bool $includeDeleted = false): ?array
    {
        $sql = self::SELECT_TRAJET . ' WHERE t.id = :id';
        if (!$includeDeleted) {
            $sql .= ' AND t.deleted_at IS NULL';
        }
        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute(['id' => $id]);
        $trajet = $stmt->fetch(PDO::FETCH_ASSOC);
        return $trajet === false ? null : $trajet;
    }

    public function getVehicules(): array
    {
        $stmt = $this->db->query(
            'SELECT v.id, v.immatriculation, v.marque, v.modele, v.nombre_places,
                    cv.id AS categorie_id, cv.code AS categorie_code, cv.libelle AS categorie_libelle
             FROM vehicules v
             INNER JOIN categorie_vehicules cv ON cv.id = v.categorie_vehicule_id
             WHERE v.actif = 1 AND v.deleted_at IS NULL AND cv.actif = 1
             ORDER BY cv.libelle, v.immatriculation'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getChauffeurs(): array
    {
        $stmt = $this->db->query(
            'SELECT id, nom_complet, numero_permis FROM chauffeurs
             WHERE actif = 1 AND deleted_at IS NULL ORDER BY nom_complet'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getVilles(): array
    {
        return $this->db->query('SELECT id, nom FROM villes ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatuts(): array
    {
        return $this->db->query('SELECT code, libelle FROM statuts_trajet ORDER BY ordre')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCategories(): array
    {
        return $this->db->query(
            'SELECT id, code, libelle FROM categorie_vehicules WHERE actif = 1 ORDER BY libelle'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getVehiculesUtilises(): array
    {
        $stmt = $this->db->query(
            'SELECT DISTINCT v.id, v.immatriculation
             FROM vehicules v INNER JOIN trajets t ON t.vehicule_id = v.id
             WHERE t.deleted_at IS NULL ORDER BY v.immatriculation'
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
        $stmt = $this->db->prepare(
            'SELECT 1 FROM vehicules WHERE id = :id AND actif = 1 AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    public function chauffeurExiste(int $id): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM chauffeurs WHERE id = :id AND actif = 1 AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    public function statutExiste(string $code): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM statuts_trajet WHERE code = :code');
        $stmt->execute(['code' => $code]);
        return $stmt->fetchColumn() !== false;
    }

    public function getVehiculeCapacite(int $id): ?int
    {
        $stmt = $this->db->prepare('SELECT nombre_places FROM vehicules WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $capacite = $stmt->fetchColumn();
        return $capacite === false ? null : (int) $capacite;
    }

    public function countReservations(int $id): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(DISTINCT reservation_id) FROM lignes_reservation WHERE trajet_id = :id'
        );
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO trajets
                (ville_depart_id, ville_arrivee_id, date_depart, prix_place, vehicule_id, chauffeur_id, statut_code, notes)
             VALUES
                (:ville_depart_id, :ville_arrivee_id, :date_depart, :prix_place, :vehicule_id, :chauffeur_id, :statut_code, :notes)'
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
                prix_place = :prix_place,
                vehicule_id = :vehicule_id,
                chauffeur_id = :chauffeur_id,
                statut_code = :statut_code,
                notes = :notes,
                modifie_le = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data);
        return $stmt->rowCount() > 0;
    }

    public function softDelete(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE trajets SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function hardDelete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM trajets WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    private function buildFilters(string $search, array $filters): array
    {
        $conditions = ['t.deleted_at IS NULL'];
        $params = [];
        if ($search !== '') {
            $conditions[] = '(vd.nom LIKE :search OR va.nom LIKE :search OR st.libelle LIKE :search
                       OR v.immatriculation LIKE :search OR c.nom_complet LIKE :search
                       OR cv.libelle LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if (!empty($filters['status'])) {
            $conditions[] = 't.statut_code = :status';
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
        if (!empty($filters['category_id'])) {
            $conditions[] = 'cv.id = :category_id';
            $params['category_id'] = (int) $filters['category_id'];
        }
        if (!empty($filters['departure_from'])) {
            $conditions[] = 't.date_depart >= :departure_from';
            $params['departure_from'] = $filters['departure_from'];
        }
        if (!empty($filters['departure_to'])) {
            $conditions[] = 'date(t.date_depart) <= :departure_to';
            $params['departure_to'] = $filters['departure_to'];
        }
        return [' WHERE ' . implode(' AND ', $conditions), $params];
    }

    private function bindFilters(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $name => $value) {
            $isId = in_array($name, ['city_id', 'vehicle_id', 'category_id'], true);
            $stmt->bindValue(':' . $name, $value, $isId ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }
}
