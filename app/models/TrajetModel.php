<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class TrajetModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT t.id, t.ville_depart, t.ville_arrivee, t.date_depart, t.prix,
                    t.statut, t.notes, t.cree_le, t.modifie_le,
                    v.id AS vehicule_id, v.immatriculation, v.marque, v.modele,
                    v.nombre_places AS capacite,
                    c.id AS chauffeur_id, c.nom_complet AS chauffeur_nom,
                    MAX(0, v.nombre_places - COALESCE((
                        SELECT SUM(r.nombre_places)
                        FROM reservations r
                        WHERE r.trajet_id = t.id AND r.statut != \'annulee\'
                    ), 0)) AS places_disponibles
             FROM trajets t
             INNER JOIN vehicules v ON v.id = t.vehicule_id
             INNER JOIN chauffeurs c ON c.id = t.chauffeur_id
             ORDER BY t.date_depart DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT t.id, t.ville_depart, t.ville_arrivee, t.date_depart, t.prix,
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
             WHERE t.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $trajet = $stmt->fetch(PDO::FETCH_ASSOC);

        return $trajet === false ? null : $trajet;
    }
}
