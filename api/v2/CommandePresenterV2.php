<?php

namespace api\v2;

class CommandePresenterV2
{
 
    public static function presenter(array $commande): array
    {
        $data = [
            'id' => (int) ($commande['id'] ?? 0),
            'reference' => $commande['reference'] ?? null,
            'client' => [
                'nom' => $commande['client_nom'] ?? null,
                'email' => $commande['client_email'] ?? null,
                'telephone' => $commande['client_telephone'] ?? null,
            ],
            'montant' => [
                'valeur' => (int) ($commande['montant_total'] ?? 0),
                'devise' => 'MGA',
            ],
            'statut' => $commande['statut'] ?? null,
            'statut_libelle' => $commande['statut_libelle'] ?? null,
            'date_reservation' => $commande['reserve_le'] ?? null,
        ];

        foreach (['nombre_places', 'nombre_trajets'] as $champ) {
            if (array_key_exists($champ, $commande)) {
                $data[$champ] = (int) $commande[$champ];
            }
        }
        foreach (['itineraires', 'premiere_date', 'createur_nom'] as $champ) {
            if (array_key_exists($champ, $commande)) {
                $data[$champ] = $commande[$champ];
            }
        }

        return $data;
    }
}
