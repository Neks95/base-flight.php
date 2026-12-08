<?php

declare(strict_types=1);

namespace app\models;

use DateInterval;
use DateTime;
use PDO;

class DashboardModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getIndicateurs(): array
    {
        $trajets = $this->db->query(
            "SELECT COUNT(*) FROM trajets
             WHERE statut = 'programme' AND date_depart >= datetime('now')"
        )->fetchColumn();

        $reservations = $this->db->query(
            "SELECT COUNT(*) FROM reservations WHERE statut = 'confirmee'"
        )->fetchColumn();

        $recettes = $this->db->query(
            "SELECT COALESCE(SUM(montant_total), 0) FROM reservations WHERE statut = 'confirmee'"
        )->fetchColumn();

        $places = $this->db->query(
            "SELECT COALESCE((
                SELECT SUM(v.nombre_places)
                FROM trajets t
                INNER JOIN vehicules v ON v.id = t.vehicule_id
                WHERE t.statut = 'programme' AND t.date_depart >= datetime('now')
             ), 0) - COALESCE((
                SELECT SUM(r.nombre_places)
                FROM reservations r
                INNER JOIN trajets t ON t.id = r.trajet_id
                WHERE t.statut = 'programme' AND t.date_depart >= datetime('now')
                    AND r.statut != 'annulee'
             ), 0)"
        )->fetchColumn();

        return [
            'trajets_a_venir' => (int) $trajets,
            'reservations_confirmees' => (int) $reservations,
            'recettes_confirmees' => (int) $recettes,
            'places_disponibles' => max(0, (int) $places),
        ];
    }

    public function getReservationsSeptJours(): array
    {
        $stmt = $this->db->query(
            "SELECT date(reserve_le) AS jour, COUNT(*) AS nombre
             FROM reservations
             WHERE statut != 'annulee'
                AND date(reserve_le) BETWEEN date('now', '-6 days') AND date('now')
             GROUP BY date(reserve_le)
             ORDER BY jour"
        );
        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $parJour = [];
        foreach ($lignes as $ligne) {
            $parJour[$ligne['jour']] = (int) $ligne['nombre'];
        }

        $date = new DateTime('today');
        $date->sub(new DateInterval('P6D'));
        $resultat = [];
        for ($i = 0; $i < 7; $i++) {
            $cle = $date->format('Y-m-d');
            $resultat[] = [
                'jour' => $cle,
                'label' => $date->format('d/m'),
                'nombre' => $parJour[$cle] ?? 0,
            ];
            $date->add(new DateInterval('P1D'));
        }

        return $resultat;
    }

    public function getDernieresReservations(int $limite = 5): array
    {
        $limite = max(1, min(20, $limite));
        $stmt = $this->db->query(
            'SELECT r.id, r.reference, r.nombre_places, r.montant_total, r.statut, r.reserve_le,
                    c.nom_complet AS client_nom,
                    t.id AS trajet_id, vd.nom AS ville_depart, va.nom AS ville_arrivee
             FROM reservations r
             INNER JOIN clients c ON c.id = r.client_id
             INNER JOIN trajets t ON t.id = r.trajet_id
             INNER JOIN villes vd ON vd.id = t.ville_depart_id
             INNER JOIN villes va ON va.id = t.ville_arrivee_id
             ORDER BY r.reserve_le DESC, r.id DESC
             LIMIT ' . $limite
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
