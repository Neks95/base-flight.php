<?php

declare(strict_types=1);

namespace database\seeders;

use PDO;

class UserSeeder
{
    public function __construct(private PDO $db)
    {
    }

    public function run(): void
    {
        $users = [
            [
                'nom_complet' => 'Administrateur',
                'email' => 'admin@exemple.fr',
                'password' => password_hash('Admin123!', PASSWORD_DEFAULT),
                'role' => 'administrateur',
            ],
            [
                'nom_complet' => 'Gestionnaire',
                'email' => 'gestionnaire@exemple.fr',
                'password' => password_hash('Gestionnaire123!', PASSWORD_DEFAULT),
                'role' => 'gestionnaire',
            ],
        ];

        $stmt = $this->db->prepare(
            'INSERT OR IGNORE INTO membres (nom_complet, email, password, role)
             VALUES (:nom_complet, :email, :password, :role)'
        );

        foreach ($users as $user) {
            $stmt->execute($user);
        }
    }
}
