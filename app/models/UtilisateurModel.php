<?php

declare(strict_types=1);

namespace app\models;

use InvalidArgumentException;
use PDO;

class UtilisateurModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT id, nom_complet, email, telephone, role, notifications_email, inscrit_le
             FROM utilisateurs
             ORDER BY id DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nom_complet, email, telephone, role, notifications_email, inscrit_le
             FROM utilisateurs
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        return $utilisateur === false ? null : $utilisateur;
    }

    public function getWithPassword(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nom_complet, email, telephone, password, role, notifications_email, inscrit_le
             FROM utilisateurs WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        return $utilisateur === false ? null : $utilisateur;
    }

    public function emailExiste(string $email, int $exceptId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM utilisateurs WHERE email = :email AND id != :id LIMIT 1');
        $stmt->execute(['email' => $email, 'id' => $exceptId]);
        return $stmt->fetchColumn() !== false;
    }

    public function updateProfile(int $id, array $data): bool
    {
        $data['id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE utilisateurs SET
                nom_complet = :nom_complet,
                email = :email,
                telephone = :telephone,
                notifications_email = :notifications_email
             WHERE id = :id'
        );
        $stmt->execute($data);

        return $stmt->rowCount() > 0;
    }

    public function resetPassword(int $id, string $newPassword): bool
    {
        if (strlen($newPassword) < 8) {
            throw new InvalidArgumentException('Le mot de passe doit contenir au moins 8 caractères.');
        }

        $stmt = $this->db->prepare('UPDATE utilisateurs SET password = :password WHERE id = :id');
        $stmt->execute([
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }
}
