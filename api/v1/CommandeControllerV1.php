<?php

namespace api\v1;

use app\models\ReservationModel;
use api\Reponse;

use Flight;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = ReservationModel::getAll();
        Reponse::ok(array_map([CommandePresenterV1::class, 'presenter'], $liste));
    }

    public static function lire(string $id): void
    {
        $commande = ReservationModel::getById((int) $id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok(CommandePresenterV1::presenter($commande));
    }

    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = ReservationModel::valider($data);
        if ($erreurs !== []) {
            Reponse::erreur(self::messageErreur($erreurs), 400);
            return;
        }

        $id = ReservationModel::create([
            'client_id' => (int) $data['client_id'],
            'cree_par_utilisateur_id' => (int) $data['cree_par_utilisateur_id'],
            'montant_total' => (int) ($data['montant_total'] ?? 0),
            'statut_code' => (string) ($data['statut_code'] ?? 'en_attente'),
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

        if (ReservationModel::getById((int) $id) === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $erreurs = ReservationModel::valider($data, true);
        if ($erreurs !== []) {
            Reponse::erreur(self::messageErreur($erreurs), 400);
            return;
        }

        $updates = [];
        foreach (['client_id', 'montant_total', 'statut_code'] as $champ) {
            if (array_key_exists($champ, $data)) {
                $updates[$champ] = $champ === 'statut_code'
                    ? (string) $data[$champ]
                    : (int) $data[$champ];
            }
        }
        if ($updates === []) {
            Reponse::erreur('Aucun champ a modifier', 400);
            return;
        }

        if (!ReservationModel::modifier((int) $id, $updates)) {
            Reponse::erreur('Erreur lors de la mise a jour de la commande', 500);
            return;
        }

        Reponse::ok(['message' => 'Commande mise a jour avec succes']);
    }

    public static function supprimer(string $id): void
    {
        if (!ReservationModel::hardDelete((int) $id)) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Flight::response()->status(204);
    }

    /**
     * Format d'erreur v1 impose : un seul message "champ : probleme".
     */
    private static function messageErreur(array $erreurs): string
    {
        $champ = array_key_first($erreurs);
        return $champ . ' : ' . $erreurs[$champ];
    }
}
