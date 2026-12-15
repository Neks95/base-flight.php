<?php

namespace api;

use Flight;

/**
 * Annonce la depreciation de l'API v1 sans la supprimer :
 * - Deprecation : la version est deconseillee
 * - Sunset      : date de retrait prevue
 * - Link        : version de remplacement
 */
class DeprecationMiddleware
{
    public function before(): void
    {
        $response = Flight::response();
        $response->header('Deprecation', 'true');
        $response->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
        $response->header('Link', '</api/v2>; rel="successor-version"');
    }
}
