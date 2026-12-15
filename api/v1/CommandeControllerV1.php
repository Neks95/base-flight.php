<?php

namespace api\v1;

use app\models\ReservationModel;
use api\Reponse;

use Flight;
use PDOException;


class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = ReservationModel::getAll();
        Flight::json($liste);
    }

    public static function lire(string $id): void
    {
        $commande = ReservationModel::getById((int) $id);
        if ($commande) {
            Reponse::ok($commande);
        } else {
            Reponse::erreur('Commande introuvable', 404);
        }
    }

    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $clientId = $data['client_id'] ?? null;
        $creatorId = $data['cree_par_utilisateur_id'] ?? null;
        $amount = $data['montant_total'] ?? 0;
        $status = $data['statut_code'] ?? 'en_attente';
        if (
            $clientId === false || $creatorId === false || $amount === false || !is_string($status)|| !ReservationModel::statutExiste($status)
        ) {
            Reponse::erreur('Donnees de commande invalides', 400);
            return;
        }
            $id = ReservationModel::create([
                'client_id' => $clientId,
                'cree_par_utilisateur_id' => $creatorId,
                'montant_total' => $amount,
                'statut_code' => $status,
            ]);

        Flight::response()->header('Location', '/api/v1/commandes/' . $id);
        Reponse::ok(['id' => $id], 201);
    }

    public static function modifier(string $id): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $commande = ReservationModel::getById((int) $id);
        if (!$commande) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $updates = [];
        if (array_key_exists('montant_total', $data)) {
            $amount = $data['montant_total'];
            $updates['montant_total'] = $amount;
        }
        if (array_key_exists('statut_code', $data)) {
            $updates['statut_code'] = $data['statut_code'];
        }
        if(array_key_exists('client_id', $data)) {
            $updates['client_id'] = $data['client_id'];
        }

        $updated = ReservationModel::modifier((int) $id, $updates);
        if ($updated) {
            Reponse::ok(['message' => 'Commande mise a jour avec succes']);
        } else {
            Reponse::erreur('Erreur lors de la mise e jour de la commande', 500);
        }
    }

    public static function supprimer(string $id): void
    {
        if (!ReservationModel::hardDelete((int) $id)) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Flight::response()->status(204);
    }
}
