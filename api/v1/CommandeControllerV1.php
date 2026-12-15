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
}