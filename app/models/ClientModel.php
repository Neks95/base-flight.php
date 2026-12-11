<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class ClientModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(int $limit = PHP_INT_MAX, int $offset = 0, string $search = '', array $filters = [], string $sort = 'nom', string $direction = 'asc'): array
    {
        $sql = 'SELECT c.id, c.nom_complet, c.email, c.telephone, c.cree_le,
                    COUNT(r.id) AS nombre_reservations,
                    MAX(r.reserve_le) AS derniere_reservation
             FROM clients c
             LEFT JOIN reservations r ON r.client_id = c.id AND r.deleted_at IS NULL
             ';
        $conditions = ['c.deleted_at IS NULL'];
        $params = [];
        if ($search !== '') {
            $conditions[] = '(c.nom_complet LIKE :search
                      OR c.email LIKE :search
                      OR c.telephone LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if (!empty($filters['client_name'])) {
            $conditions[] = 'c.nom_complet LIKE :client_name';
            $params['client_name'] = '%' . $filters['client_name'] . '%';
        }
        if (($filters['reservation_count'] ?? '') === 'none') {
            $conditions[] = 'NOT EXISTS (SELECT 1 FROM reservations r2 WHERE r2.client_id = c.id AND r2.deleted_at IS NULL)';
        } elseif (($filters['reservation_count'] ?? '') === 'one') {
            $conditions[] = '(SELECT COUNT(*) FROM reservations r2 WHERE r2.client_id = c.id AND r2.deleted_at IS NULL) = 1';
        } elseif (($filters['reservation_count'] ?? '') === 'multiple') {
            $conditions[] = '(SELECT COUNT(*) FROM reservations r2 WHERE r2.client_id = c.id AND r2.deleted_at IS NULL) > 1';
        }
        if (!empty($filters['last_reserved_from'])) {
            $conditions[] = 'date((SELECT MAX(r2.reserve_le) FROM reservations r2 WHERE r2.client_id = c.id AND r2.deleted_at IS NULL)) >= :last_reserved_from';
            $params['last_reserved_from'] = $filters['last_reserved_from'];
        }
        if (!empty($filters['last_reserved_to'])) {
            $conditions[] = 'date((SELECT MAX(r2.reserve_le) FROM reservations r2 WHERE r2.client_id = c.id AND r2.deleted_at IS NULL)) <= :last_reserved_to';
            $params['last_reserved_to'] = $filters['last_reserved_to'];
        }
        if ($conditions !== []) {
            $sql .= 'WHERE ' . implode(' AND ', $conditions) . ' ';
        }
        $sortColumns = [
            'nom' => 'c.nom_complet', 'email' => 'c.email', 'telephone' => 'c.telephone',
            'reservations' => 'nombre_reservations', 'derniere_reservation' => 'derniere_reservation',
        ];
        $sortExpression = $sortColumns[$sort] ?? $sortColumns['nom'];
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
        $sql .= 'GROUP BY c.id ORDER BY ' . $sortExpression . ' ' . $direction . ', c.id LIMIT :limit OFFSET :offset';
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
        $sql = 'SELECT COUNT(*) FROM clients c';
        $conditions = ['c.deleted_at IS NULL'];
        $params = [];
        if ($search !== '') {
            $conditions[] = '(c.nom_complet LIKE :search
                      OR c.email LIKE :search
                      OR c.telephone LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if (!empty($filters['client_name'])) {
            $conditions[] = 'c.nom_complet LIKE :client_name';
            $params['client_name'] = '%' . $filters['client_name'] . '%';
        }
        if (($filters['reservation_count'] ?? '') === 'none') {
            $conditions[] = 'NOT EXISTS (SELECT 1 FROM reservations r2 WHERE r2.client_id = c.id AND r2.deleted_at IS NULL)';
        } elseif (($filters['reservation_count'] ?? '') === 'one') {
            $conditions[] = '(SELECT COUNT(*) FROM reservations r2 WHERE r2.client_id = c.id AND r2.deleted_at IS NULL) = 1';
        } elseif (($filters['reservation_count'] ?? '') === 'multiple') {
            $conditions[] = '(SELECT COUNT(*) FROM reservations r2 WHERE r2.client_id = c.id AND r2.deleted_at IS NULL) > 1';
        }
        if (!empty($filters['last_reserved_from'])) {
            $conditions[] = 'date((SELECT MAX(r2.reserve_le) FROM reservations r2 WHERE r2.client_id = c.id AND r2.deleted_at IS NULL)) >= :last_reserved_from';
            $params['last_reserved_from'] = $filters['last_reserved_from'];
        }
        if (!empty($filters['last_reserved_to'])) {
            $conditions[] = 'date((SELECT MAX(r2.reserve_le) FROM reservations r2 WHERE r2.client_id = c.id AND r2.deleted_at IS NULL)) <= :last_reserved_to';
            $params['last_reserved_to'] = $filters['last_reserved_to'];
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

    public function createOrUpdate(array $data): int
    {
        $stmt = $this->db->prepare('SELECT id FROM clients WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $data['email']]);
        $id = $stmt->fetchColumn();

        if ($id !== false) {
            $update = $this->db->prepare(
                'UPDATE clients SET nom_complet = :nom_complet, telephone = :telephone, deleted_at = NULL WHERE id = :id'
            );
            $update->execute([
                'nom_complet' => $data['nom_complet'],
                'telephone' => $data['telephone'],
                'id' => (int) $id,
            ]);
            return (int) $id;
        }

        $insert = $this->db->prepare(
            'INSERT INTO clients (nom_complet, email, telephone)
             VALUES (:nom_complet, :email, :telephone)'
        );
        $insert->execute($data);

        return (int) $this->db->lastInsertId();
    }
}
