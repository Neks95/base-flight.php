<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class AuditLogModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function log(
        ?int $userId,
        string $action,
        ?string $targetTable = null,
        ?int $targetId = null,
        ?string $details = null,
        ?string $ipAddress = null
    ): bool {
        $stmt = $this->db->prepare(
            'INSERT INTO audit_logs (user_id, action, target_table, target_id, details, ip_address)
             VALUES (:user_id, :action, :target_table, :target_id, :details, :ip_address)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'action' => $action,
            'target_table' => $targetTable,
            'target_id' => $targetId,
            'details' => $details,
            'ip_address' => $ipAddress,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function getAll(
        int $limit = PHP_INT_MAX,
        int $offset = 0,
        string $search = '',
        array $filters = []
    ): array {
        $sql = 'SELECT al.id, al.user_id, u.nom_complet, al.action, al.target_table, al.target_id,
                       al.details, al.ip_address, al.created_at
             FROM audit_logs al
             LEFT JOIN utilisateurs u ON u.id = al.user_id';
        $conditions = [];
        $params = [];

        if ($search !== '') {
            $conditions[] = '(u.nom_complet LIKE :search
                      OR al.action LIKE :search
                      OR al.target_table LIKE :search
                      OR al.details LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if (!empty($filters['action'])) {
            $conditions[] = 'al.action = :action';
            $params['action'] = $filters['action'];
        }
        if (!empty($filters['user_id'])) {
            $conditions[] = 'al.user_id = :user_id';
            $params['user_id'] = (int) $filters['user_id'];
        }
        if (!empty($filters['date_from'])) {
            $conditions[] = 'al.created_at >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = 'al.created_at <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY al.created_at DESC, al.id DESC LIMIT :limit OFFSET :offset';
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
        $sql = 'SELECT COUNT(*) FROM audit_logs al
                LEFT JOIN utilisateurs u ON u.id = al.user_id';
        $conditions = [];
        $params = [];

        if ($search !== '') {
            $conditions[] = '(u.nom_complet LIKE :search
                      OR al.action LIKE :search
                      OR al.target_table LIKE :search
                      OR al.details LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if (!empty($filters['action'])) {
            $conditions[] = 'al.action = :action';
            $params['action'] = $filters['action'];
        }
        if (!empty($filters['user_id'])) {
            $conditions[] = 'al.user_id = :user_id';
            $params['user_id'] = (int) $filters['user_id'];
        }
        if (!empty($filters['date_from'])) {
            $conditions[] = 'al.created_at >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = 'al.created_at <= :date_to';
            $params['date_to'] = $filters['date_to'];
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

    public function getDistinctActions(): array
    {
        $stmt = $this->db->query('SELECT DISTINCT action FROM audit_logs ORDER BY action');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getUsers(): array
    {
        $stmt = $this->db->query(
            'SELECT DISTINCT u.id, u.nom_complet
             FROM audit_logs al
             JOIN utilisateurs u ON u.id = al.user_id
             ORDER BY u.nom_complet'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
