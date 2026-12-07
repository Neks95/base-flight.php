<?php

declare(strict_types=1);

namespace app\commands;

use flight\commands\AbstractBaseCommand;
use PDO;
use PDOException;

class SeedCommand extends AbstractBaseCommand
{
    public function __construct(array $config)
    {
        parent::__construct('seed', 'Creates the initial administrator and manager accounts.', $config);
    }

    public function execute(): void
    {
        $io = $this->app()->io();
        $filePath = $this->config['database']['file_path'] ?? null;

        if (!is_string($filePath) || $filePath === '') {
            $io->error('Set database.file_path in app/config/config.php first.', true);
            return;
        }

        try {
            $directory = dirname($filePath);
            if (!is_dir($directory)) {
                mkdir($directory, 0775, true);
            }

            $db = new PDO('sqlite:' . $filePath);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $tableExists = $db->query(
                "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'membres'"
            )->fetchColumn() !== false;

            if (!$tableExists) {
                $schema = file_get_contents($this->projectRoot . '/database/schema.sql');
                if ($schema === false) {
                    throw new PDOException('Schema file not found.');
                }
                $db->exec($schema);
            } else {
                $columns = $db->query('PRAGMA table_info(membres)')->fetchAll(PDO::FETCH_COLUMN, 1);
                $legacyPasswordHash = '$2y$10$igUDcKdJJSPYXoE86fRoJu6OwtiSIn30VK3V4Ouu0kwshOTO8oNCi';

                if (!in_array('password', $columns, true)) {
                    $db->exec("ALTER TABLE membres ADD COLUMN password TEXT NOT NULL DEFAULT '{$legacyPasswordHash}'");
                }
                if (!in_array('role', $columns, true)) {
                    $db->exec("ALTER TABLE membres ADD COLUMN role TEXT NOT NULL DEFAULT 'utilisateur'");
                }
            }

            $db->query('SELECT id, nom_complet, email, password, role FROM membres LIMIT 0');
            require_once $this->projectRoot . '/database/seeders/UserSeeder.php';
            $seeder = new \database\seeders\UserSeeder($db);
            $seeder->run();
        } catch (PDOException $exception) {
            $io->error('Unable to initialize or seed the SQLite database.', true);
            return;
        }

        $io->ok('Initial administrator and manager accounts seeded.');
    }
}
