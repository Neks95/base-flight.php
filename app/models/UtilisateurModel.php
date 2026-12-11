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

    public function getAll(int $limit = PHP_INT_MAX, int $offset = 0, string $search = '', array $filters = [], string $sort = 'id', string $direction = 'desc'): array
    {
        $sql = 'SELECT id, nom_complet, email, telephone, role, notifications_email, inscrit_le FROM utilisateurs';
        $conditions = [];
        $params = [];
        if ($search !== '') {
            $conditions[] = '(nom_complet LIKE :search
                      OR email LIKE :search
                      OR telephone LIKE :search
                      OR role LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if (!empty($filters['role'])) {
            $conditions[] = 'role = :role';
            $params['role'] = $filters['role'];
        }
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sortColumns = ['id' => 'id', 'nom' => 'nom_complet', 'email' => 'email', 'telephone' => 'telephone', 'role' => 'role'];
        $sortExpression = $sortColumns[$sort] ?? $sortColumns['id'];
        $direction = strtolower($direction) === 'asc' ? 'ASC' : 'DESC';
        $sql .= ' ORDER BY ' . $sortExpression . ' ' . $direction . ', id DESC LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll(string $search = '', array $filters = []): int
    {
        $sql = 'SELECT COUNT(*) FROM utilisateurs';
        $conditions = [];
        $params = [];
        if ($search !== '') {
            $conditions[] = '(nom_complet LIKE :search
                      OR email LIKE :search
                      OR telephone LIKE :search
                      OR role LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if (!empty($filters['role'])) {
            $conditions[] = 'role = :role';
            $params['role'] = $filters['role'];
        }
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $stmt = $this->db->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
        $stmt->execute();
        return (int) $stmt->fetchColumn();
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

    public function updateRole(int $id, string $role): bool
    {
        $stmt = $this->db->prepare('UPDATE utilisateurs SET role = :role WHERE id = :id');
        $stmt->execute(['role' => $role, 'id' => $id]);

        return $stmt->rowCount() > 0;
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

    public function getByResetToken(string $token): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nom_complet, email, telephone, password, role, notifications_email, inscrit_le,
                    reset_token, reset_expires_at
             FROM utilisateurs
             WHERE reset_token = :token
               AND reset_expires_at > CURRENT_TIMESTAMP
             LIMIT 1'
        );
        $stmt->execute(['token' => $token]);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        return $utilisateur === false ? null : $utilisateur;
    }

    public function setResetToken(int $id, string $token, string $expiresAt): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateurs SET reset_token = :token, reset_expires_at = :expires_at WHERE id = :id'
        );
        $stmt->execute([
            'token' => $token,
            'expires_at' => $expiresAt,
            'id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function clearResetToken(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateurs SET reset_token = NULL, reset_expires_at = NULL WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function canRequestReset(string $email): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM password_reset_requests
             WHERE email = :email
               AND created_at > datetime(\'now\', \'-7 days\')'
        );
        $stmt->execute(['email' => $email]);
        $count = (int) $stmt->fetchColumn();

        return $count === 0;
    }

    public function logResetRequest(string $email): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO password_reset_requests (email, created_at)
             VALUES (:email, CURRENT_TIMESTAMP)'
        );
        $stmt->execute(['email' => $email]);
    }

    public function setEmailVerificationToken(int $id, string $token, string $expiresAt): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateurs SET email_verification_token = :token, email_verification_token_expires_at = :expires_at WHERE id = :id'
        );
        $stmt->execute([
            'token' => $token,
            'expires_at' => $expiresAt,
            'id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function getByEmailVerificationToken(string $token): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nom_complet, email, telephone, password, role, notifications_email, inscrit_le,
                    email_verified_at, pending_email, email_verification_token, email_verification_token_expires_at
             FROM utilisateurs
             WHERE email_verification_token = :token
               AND email_verification_token_expires_at > CURRENT_TIMESTAMP
             LIMIT 1'
        );
        $stmt->execute(['token' => $token]);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        return $utilisateur === false ? null : $utilisateur;
    }

    public function clearEmailVerificationToken(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateurs SET email_verification_token = NULL, email_verification_token_expires_at = NULL WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function setEmailVerified(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateurs SET email_verified_at = CURRENT_TIMESTAMP, email_verification_token = NULL, email_verification_token_expires_at = NULL WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function setPendingEmail(int $id, string $email): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateurs SET pending_email = :email WHERE id = :id'
        );
        $stmt->execute([
            'email' => $email,
            'id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function confirmPendingEmail(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateurs SET email = pending_email, pending_email = NULL, email_verified_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function canRequestVerification(string $email): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM email_verification_requests
             WHERE email = :email
               AND created_at > datetime(\'now\', \'-7 days\')'
        );
        $stmt->execute(['email' => $email]);
        $count = (int) $stmt->fetchColumn();

        return $count === 0;
    }

    public function logVerificationRequest(string $email): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO email_verification_requests (email, created_at)
             VALUES (:email, CURRENT_TIMESTAMP)'
        );
        $stmt->execute(['email' => $email]);
    }
}
