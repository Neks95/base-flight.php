<?php

namespace app\models;

use PDO;

class LivreModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT id, titre, auteur, isbn, exemplaires_totaux, exemplaires_disponibles, cree_le
             FROM livres
             ORDER BY id DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, titre, auteur, isbn, exemplaires_totaux, exemplaires_disponibles, cree_le
             FROM livres
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $livre = $stmt->fetch(PDO::FETCH_ASSOC);

        return $livre === false ? null : $livre;
    }
}
