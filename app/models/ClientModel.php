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

    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT c.id, c.nom_complet, c.email, c.telephone, c.cree_le,
                    COUNT(r.id) AS nombre_reservations,
                    MAX(r.reserve_le) AS derniere_reservation
             FROM clients c
             LEFT JOIN reservations r ON r.client_id = c.id
             GROUP BY c.id
             ORDER BY c.nom_complet'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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
