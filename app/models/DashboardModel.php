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

    public function getIndicateurs(int $days = 7): array
    {
        $days = $this->normalizeDays($days);
        $trajets = $this->db->query(
            "SELECT COUNT(*) FROM trajets
             WHERE deleted_at IS NULL AND statut_code = 'programme' AND date_depart >= datetime('now')"
        )->fetchColumn();

        $today = $this->db->query(
            "SELECT COUNT(*) FROM reservations
             WHERE deleted_at IS NULL AND date(reserve_le) = date('now')"
        )->fetchColumn();

        $pendingStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM reservations
             WHERE deleted_at IS NULL AND statut_code = 'en_attente'
               AND date(reserve_le) BETWEEN date('now', :debut) AND date('now')"
        );
        $pendingStmt->execute(['debut' => '-' . ($days - 1) . ' days']);
        $pending = $pendingStmt->fetchColumn();

        $revenueStmt = $this->db->prepare(
            "SELECT COALESCE(SUM(montant_total), 0) FROM reservations
             WHERE deleted_at IS NULL AND statut_code IN ('confirmee', 'terminee')
               AND date(reserve_le) BETWEEN date('now', :debut) AND date('now')"
        );
        $revenueStmt->execute(['debut' => '-' . ($days - 1) . ' days']);
        $revenue = $revenueStmt->fetchColumn();

        $places = $this->db->query(
            "SELECT COALESCE((
                SELECT SUM(v.nombre_places)
                FROM trajets t
                INNER JOIN vehicules v ON v.id = t.vehicule_id
                WHERE t.deleted_at IS NULL AND t.statut_code = 'programme' AND t.date_depart >= datetime('now')
             ), 0) - COALESCE((
                SELECT SUM(lr.nombre_places)
                FROM lignes_reservation lr
                INNER JOIN reservations r ON r.id = lr.reservation_id
                INNER JOIN trajets t ON t.id = lr.trajet_id
                WHERE t.deleted_at IS NULL AND t.statut_code = 'programme' AND t.date_depart >= datetime('now')
                  AND r.deleted_at IS NULL AND r.statut_code IN ('en_attente', 'confirmee')
             ), 0)"
        )->fetchColumn();

        return [
            'trajets_a_venir' => (int) $trajets,
            'reservations_du_jour' => (int) $today,
            'reservations_en_attente' => (int) $pending,
            'recettes_periode' => (int) $revenue,
            'places_disponibles' => max(0, (int) $places),
        ];
    }

    public function getReservationsPeriode(int $days = 7): array
    {
        $days = $this->normalizeDays($days);
        if ($days > 30) {
            return $this->getReservationsParMois($days);
        }
        $stmt = $this->db->prepare(
            "SELECT date(reserve_le) AS jour, COUNT(*) AS nombre
             FROM reservations
             WHERE deleted_at IS NULL AND statut_code != 'annulee'
               AND date(reserve_le) BETWEEN date('now', :debut) AND date('now')
             GROUP BY date(reserve_le) ORDER BY jour"
        );
        $stmt->execute(['debut' => '-' . ($days - 1) . ' days']);
        $parJour = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $parJour[$ligne['jour']] = (int) $ligne['nombre'];
        }

        $date = new DateTime('today');
        $date->sub(new DateInterval('P' . ($days - 1) . 'D'));
        $resultat = [];
        for ($i = 0; $i < $days; $i++) {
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
            'SELECT r.id, r.reference, r.montant_total, r.statut_code AS statut,
                    sr.libelle AS statut_libelle, r.reserve_le,
                    c.nom_complet AS client_nom,
                    COALESCE(SUM(lr.nombre_places), 0) AS nombre_places,
                    GROUP_CONCAT(DISTINCT vd.nom || \' -> \' || va.nom) AS itineraires
             FROM reservations r
             INNER JOIN clients c ON c.id = r.client_id
             INNER JOIN statuts_reservation sr ON sr.code = r.statut_code
             LEFT JOIN lignes_reservation lr ON lr.reservation_id = r.id
             LEFT JOIN trajets t ON t.id = lr.trajet_id
             LEFT JOIN villes vd ON vd.id = t.ville_depart_id
             LEFT JOIN villes va ON va.id = t.ville_arrivee_id
             WHERE r.deleted_at IS NULL
             GROUP BY r.id
             ORDER BY r.reserve_le DESC, r.id DESC
             LIMIT ' . $limite
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getReservationsParMois(int $days): array
    {
        $stmt = $this->db->prepare(
            "SELECT strftime('%Y-%m', reserve_le) AS mois, COUNT(*) AS nombre
             FROM reservations
             WHERE deleted_at IS NULL AND statut_code != 'annulee'
               AND date(reserve_le) BETWEEN date('now', :debut) AND date('now')
             GROUP BY strftime('%Y-%m', reserve_le) ORDER BY mois"
        );
        $stmt->execute(['debut' => '-' . ($days - 1) . ' days']);
        $parMois = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $parMois[$ligne['mois']] = (int) $ligne['nombre'];
        }

        $startDate = new DateTime('today');
        $startDate->sub(new DateInterval('P' . ($days - 1) . 'D'));
        $date = (new DateTime('first day of this month'))
            ->setDate((int) $startDate->format('Y'), (int) $startDate->format('m'), 1);
        $endDate = new DateTime('first day of this month');
        $resultat = [];
        while ($date <= $endDate) {
            $cle = $date->format('Y-m');
            $resultat[] = [
                'jour' => $cle,
                'label' => $date->format('m/Y'),
                'nombre' => $parMois[$cle] ?? 0,
            ];
            $date->add(new DateInterval('P1M'));
        }
        return $resultat;
    }

    private function normalizeDays(int $days): int
    {
        return in_array($days, [7, 30, 90, 365], true) ? $days : 7;
    }
}
