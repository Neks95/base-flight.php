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
        parent::__construct('seed', 'Crée le schéma SQLite et insère les données de démonstration.', $config);
    }

    public function execute(): void
    {
        $io = $this->app()->io();
        $filePath = $this->config['database']['file_path'] ?? null;

        if (!is_string($filePath) || $filePath === '') {
            $io->error('Configurez database.file_path dans app/config/config.php.', true);
            return;
        }

        try {
            $directory = dirname($filePath);
            if (!is_dir($directory)) {
                mkdir($directory, 0775, true);
            }

            $db = new PDO('sqlite:' . $filePath);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $db->exec('PRAGMA foreign_keys = ON');
            $db->exec('PRAGMA busy_timeout = 5000');

            foreach (['schema.sql', 'seed.sql'] as $file) {
                $sql = file_get_contents($this->projectRoot . '/database/' . $file);
                if ($sql === false) {
                    throw new PDOException('Fichier SQL introuvable : ' . $file);
                }
                $db->exec($sql);
            }

            $db->query('SELECT id FROM utilisateurs LIMIT 1')->fetch();
            $db->query('SELECT id FROM trajets LIMIT 1')->fetch();
            $db->query('SELECT id FROM reservations LIMIT 1')->fetch();
        } catch (PDOException $exception) {
            $io->error('Impossible d’initialiser la base SQLite : ' . $exception->getMessage(), true);
            return;
        }

        $io->ok('Base SQLite créée et données de démonstration insérées.', true);
    }
}
