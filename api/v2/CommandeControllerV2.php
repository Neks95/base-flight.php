<?php

namespace api\v2;

use app\models\ReservationModel;
use api\Reponse;

use Flight;

class CommandeControllerV2
{
    public static function lister(): void
    {
        $query = Flight::request()->query;
        $page = max(1, (int) ($query['page'] ?? 1));
        $limite = min(100, max(1, (int) ($query['limite'] ?? 10)));
        $statut = trim((string) ($query['statut'] ?? ''));

        if ($statut !== '' && !ReservationModel::statutExiste($statut)) {
            Reponse::erreurV2('VALIDATION', 'statut : valeur inconnue', ['statut' => 'valeur inconnue'], 400);
            return;
        }

        $filtre = $statut !== '' ? $statut : null;
        $total = ReservationModel::compter($filtre);
        $lignes = ReservationModel::lister($filtre, $limite, ($page - 1) * $limite);

        Reponse::ok([
            'data' => array_map([CommandePresenterV2::class, 'presenter'], $lignes),
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => $total,
            ],
        ]);
    }

    public static function lire(string $id): void
    {
        $commande = ReservationModel::getById((int) $id);
        if ($commande === null) {
            Reponse::erreurV2('NOT_FOUND', 'Commande introuvable', [], 404);
            return;
        }

        Reponse::ok(CommandePresenterV2::presenter($commande));
    }

    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreurV2('BAD_REQUEST', 'Corps JSON invalide', [], 400);
            return;
        }

        $erreurs = ReservationModel::valider($data);
        if ($erreurs !== []) {
            Reponse::erreurV2('VALIDATION', self::messageErreur($erreurs), $erreurs, 400);
            return;
        }

        $id = ReservationModel::create([
            'client_id' => (int) $data['client_id'],
            'cree_par_utilisateur_id' => (int) $data['cree_par_utilisateur_id'],
            'montant_total' => (int) ($data['montant_total'] ?? 0),
            'statut_code' => (string) ($data['statut_code'] ?? 'en_attente'),
        ]);

        Flight::response()->header('Location', '/api/v2/commandes/' . $id);
        Reponse::ok(CommandePresenterV2::presenter(ReservationModel::getById($id) ?? []), 201);
    }

    public static function modifier(string $id): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreurV2('BAD_REQUEST', 'Corps JSON invalide', [], 400);
            return;
        }

        if (ReservationModel::getById((int) $id) === null) {
            Reponse::erreurV2('NOT_FOUND', 'Commande introuvable', [], 404);
            return;
        }

        $erreurs = ReservationModel::valider($data, true);
        if ($erreurs !== []) {
            Reponse::erreurV2('VALIDATION', self::messageErreur($erreurs), $erreurs, 400);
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
            Reponse::erreurV2('VALIDATION', 'Aucun champ a modifier', [], 400);
            return;
        }

        if (!ReservationModel::modifier((int) $id, $updates)) {
            Reponse::erreurV2('SERVER_ERROR', 'Erreur lors de la mise a jour de la commande', [], 500);
            return;
        }

        Reponse::ok(CommandePresenterV2::presenter(ReservationModel::getById((int) $id) ?? []));
    }

    public static function supprimer(string $id): void
    {
        if (!ReservationModel::hardDelete((int) $id)) {
            Reponse::erreurV2('NOT_FOUND', 'Commande introuvable', [], 404);
            return;
        }

        Flight::response()->status(204);
    }

    private static function messageErreur(array $erreurs): string
    {
        $champ = array_key_first($erreurs);
        return $champ . ' : ' . $erreurs[$champ];
    }
}
