<?php

namespace app\models;

use InvalidArgumentException;
use PDO;

class MembreModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT id, nom_complet, email, telephone, role, inscrit_le
             FROM membres
             ORDER BY id DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nom_complet, email, telephone, role, inscrit_le
             FROM membres
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $membre = $stmt->fetch(PDO::FETCH_ASSOC);

        return $membre === false ? null : $membre;
    }

    public function resetPassword(int $id, string $newPassword): bool
    {
        if (strlen($newPassword) < 8) {
            throw new InvalidArgumentException('Le mot de passe doit contenir au moins 8 caracteres.');
        }

        $stmt = $this->db->prepare('UPDATE membres SET password = :password WHERE id = :id');
        $stmt->execute([
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }
}
