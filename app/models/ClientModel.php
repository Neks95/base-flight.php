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

    public function getAll(int $limit = PHP_INT_MAX, int $offset = 0, string $search = ''): array
    {
        $sql = 'SELECT c.id, c.nom_complet, c.email, c.telephone, c.cree_le,
                    COUNT(r.id) AS nombre_reservations,
                    MAX(r.reserve_le) AS derniere_reservation
             FROM clients c
             LEFT JOIN reservations r ON r.client_id = c.id
             ';
        if ($search !== '') {
            $sql .= 'WHERE c.nom_complet LIKE :search
                      OR c.email LIKE :search
                      OR c.telephone LIKE :search ';
        }
        $sql .= 'GROUP BY c.id ORDER BY c.nom_complet, c.id LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        if ($search !== '') {
            $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll(string $search = ''): int
    {
        $sql = 'SELECT COUNT(*) FROM clients c';
        if ($search !== '') {
            $sql .= ' WHERE c.nom_complet LIKE :search
                      OR c.email LIKE :search
                      OR c.telephone LIKE :search';
        }
        $stmt = $this->db->prepare($sql);
        if ($search !== '') {
            $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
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
                'UPDATE clients SET nom_complet = :nom_complet, telephone = :telephone WHERE id = :id'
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
