# Bibil

Application web de gestion de trajets et de reservations de taxi-brousse.

## Prerequis

- PHP 7.4 ou une version 8.x
- Composer
- SQLite
- Extensions PHP PDO SQLite et JSON

Sur Debian ou Ubuntu, installez les outils avec :

```bash
sudo apt update
sudo apt install php-cli php-sqlite3 composer sqlite3
```

## Installation

Depuis la racine du projet, installez les dependances PHP :

```bash
composer install
```

Creez le fichier de configuration local s'il n'existe pas encore :

```bash
[ -f app/config/config.php ] || cp app/config/config_sample.php app/config/config.php
```

La configuration par defaut utilise la base SQLite `database/database.sqlite`.

## Initialisation de la base

Creez le schema puis ajoutez les donnees de demonstration :

```bash
sqlite3 database/database.sqlite < database/schema.sql
sqlite3 database/database.sqlite < database/seed.sql
```

Les comptes de demonstration et leurs mots de passe sont indiques dans `database/seed.sql`. Utilisez-les uniquement en local.

## Lancement

Demarrez le serveur de developpement :

```bash
composer start
```

Ouvrez ensuite [http://localhost:8000](http://localhost:8000) dans votre navigateur. Arretez le serveur avec `Ctrl+C` dans le terminal.

## Jeu de donnees de performance

Le script `database/seed-performance.sql` ajoute 10 000 trajets, reservations, clients et utilisateurs, ainsi que 10 000 lignes de reservation. Utilisez une base separee pour garder intacte la base de demonstration :

```bash
sqlite3 database/performance.sqlite < database/schema.sql
sqlite3 database/performance.sqlite < database/seed.sql
sqlite3 database/performance.sqlite < database/seed-performance.sql
```

Cette base est distincte de celle utilisee par l'application. Pour lancer l'application avec ces donnees, modifiez temporairement `database.file_path` dans `app/config/config.php` afin qu'il pointe vers `database/performance.sqlite`.
