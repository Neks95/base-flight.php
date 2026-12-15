<?php
namespace api\v1;

use app\models\ReservationModel;

use Flight;


class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = ReservationModel::getAll();
        Flight::json($liste);
    }

    public static function lire(int $id): void
    {
        // TODO : trouver la commande, répondre 200 avec l'objet
        //        ou 404 si elle n'existe pas (voir partie 3)
        $commande = ReservationModel::getById($id);
        if ($commande) {
            Flight::json([$commande], 200);
        } else {
            Flight::json(['message' => 'Commande non trouvee'], 404);
        }
    }
}