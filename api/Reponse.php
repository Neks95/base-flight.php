<?php

namespace api;

use Flight;

class Reponse
{
    public static function ok($data, int $code = 200): void
    {
        Flight::json($data, $code);
    }

    public static function erreur(string $message, int $code): void
    {
        Flight::json(['erreur' => $message], $code);
    }

    /**
     * Format d'erreur de la v2 :
     * { "erreur": { "code", "message", "champs": {...} } }
     */
    public static function erreurV2(string $code, string $message, array $champs = [], int $codeHttp = 400): void
    {
        Flight::json([
            'erreur' => [
                'code' => $code,
                'message' => $message,
                'champs' => (object) $champs,
            ],
        ], $codeHttp);
    }
}