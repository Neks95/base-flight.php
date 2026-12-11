# TaxiBrousse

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

## Comptes de démonstration

Le script `database/seed.sql` crée les comptes suivants :

| Rôle | Adresse e-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@taxibrousse.mg` | `Admin123!` |
| Gestionnaire | `gestionnaire@taxibrousse.mg` | `Gestionnaire123!` |
| Utilisateur | `employe@taxibrousse.mg` | `Utilisateur123!` |

Ces identifiants sont réservés au développement local. Ne les utilisez pas en production.

## Lancement

Demarrez le serveur de developpement :

```bash
composer start
```

Ouvrez ensuite [http://localhost:8000](http://localhost:8000) dans votre navigateur. Arretez le serveur avec `Ctrl+C` dans le terminal.

## Envoi des e-mails

L'application n'envoie pas encore de vrais e-mails. Pour faciliter les démonstrations en local, les liens de réinitialisation du mot de passe et de vérification de l'adresse e-mail sont simulés : ils apparaissent dans la réponse à la demande et sont écrits dans les fichiers de journal suivants :

- `app/log/password-reset.log`
- `app/log/email-verification.log`

Le serveur PHP doit pouvoir créer le dossier `app/log` et écrire dedans. Les jetons contenus dans ces fichiers donnent accès aux parcours correspondants ; gardez ces journaux en local et ne les publiez pas.

## Jeu de donnees de performance

Le script `database/seed-performance.sql` ajoute 10 000 trajets, reservations, clients et utilisateurs, ainsi que 10 000 lignes de reservation. Utilisez une base separee pour garder intacte la base de demonstration :

```bash
sqlite3 database/performance.sqlite < database/schema.sql
sqlite3 database/performance.sqlite < database/seed.sql
sqlite3 database/performance.sqlite < database/seed-performance.sql
```

Cette base est distincte de celle utilisee par l'application. Pour lancer l'application avec ces donnees, modifiez temporairement `database.file_path` dans `app/config/config.php` afin qu'il pointe vers `database/performance.sqlite`.
