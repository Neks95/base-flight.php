<?php

namespace api\v1;

class CommandePresenterV1
{
    /**
     * La v1 expose les champs tels que le modele les fournit.
     * Ce presentateur isole le format v1 pour que la v2 puisse
     * transformer les donnees sans toucher au modele.
     */
    public static function presenter(array $commande): array
    {
        return $commande;
    }
}
