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
}
