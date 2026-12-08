# TaxiBrousse

Application web simple de gestion de taxi-brousse, construite avec **Flight PHP**, une architecture **MVC**, **SQLite** et **Bootstrap 5**.

## Fonctionnalités

- inscription, connexion et déconnexion avec mots de passe hachés ;
- rôles visiteur, utilisateur, gestionnaire et administrateur ;
- consultation publique des trajets et de leurs détails ;
- véhicule, chauffeur, tarif et places restantes pour chaque trajet ;
- réservations liées visibles par les employés connectés ;
- création et modification des trajets par les gestionnaires et administrateurs ;
- création des réservations par les employés, avec validation de la capacité ;
- modification et suppression des réservations par les gestionnaires et administrateurs ;
- suppression des trajets sans réservation après confirmation explicite ;
- conservation des trajets liés à des réservations, avec possibilité de les annuler ;
- liste des clients alimentée lors des réservations ;
- validation côté serveur, protection CSRF et redirection après enregistrement ;
- tableau de bord gestionnaire/administrateur avec quatre indicateurs ;
- graphique des réservations des sept derniers jours et réservations récentes ;
- modification du profil et des préférences de notification ;
- changement d’e-mail ou de mot de passe avec vérification du mot de passe actuel ;
- messages de succès et d’erreur après les actions ;
- spinner et blocage du double envoi pendant la soumission des formulaires ;
- états vides explicites et réservation désactivée si aucun trajet n’est disponible ;
- gestion des comptes réservée à l’administrateur ;
- page 404 et interface responsive Bootstrap.

## Prérequis

- PHP 8.0 ou supérieur ;
- extensions PHP `pdo_sqlite` et `sqlite3` ;
- Composer (dépendances déjà installées si `vendor/` est présent).

## Installation

```bash
composer install
cp app/config/config_sample.php app/config/config.php
php runway seed
composer start
```

L’application est disponible sur <http://localhost:8000>.

`php runway seed` crée la base si nécessaire, exécute `database/schema.sql`, puis insère les données de `database/seed.sql`. Pour repartir d’une base vierge :

```bash
rm -f database/database.sqlite
php runway seed
```

Le fichier SQLite est ignoré par Git : le schéma et les données de démonstration sont les sources versionnées.

Pour mettre à niveau une base existante dont les trajets stockent encore les noms de villes, sauvegardez-la, exécutez `database/schema.sql`, puis exécutez une seule fois `database/migrations/001_villes.sql`. Les villes de démonstration et les trajets correspondants restent définis dans `database/seed.sql`.

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@taxibrousse.mg` | `Admin123!` |
| Gestionnaire | `gestionnaire@taxibrousse.mg` | `Gestionnaire123!` |
| Utilisateur | `employe@taxibrousse.mg` | `Utilisateur123!` |

Ces identifiants servent uniquement à la démonstration locale.

## Structure MVC

```text
app/
├── controllers/   # Actions des routes et contrôle des droits
├── models/        # Requêtes PDO et accès aux données
├── views/         # Vues PHP et composants Bootstrap
└── config/        # Routes, services et configuration Flight
database/
├── schema.sql     # Tables, clés, contraintes et index
└── seed.sql       # Données de démonstration
public/
├── assets/        # CSS et JavaScript de l’application
└── index.php      # Point d’entrée HTTP
```

## Vérifications utiles

```bash
find app public -name '*.php' -print0 | xargs -0 -n1 php -l
sqlite3 database/database.sqlite 'PRAGMA integrity_check; PRAGMA foreign_key_check;'
```

Les requêtes dynamiques utilisent des requêtes préparées PDO. Les clés étrangères SQLite sont activées à chaque connexion dans `app/config/services.php`. Les réservations utilisent une transaction `BEGIN IMMEDIATE` pour sérialiser le contrôle de capacité et l’écriture. Des triggers SQLite empêchent également toute surréservation ou l’affectation d’un véhicule plus petit que les places déjà réservées, même hors de l’application.

## Droits principaux

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:---:|:---:|:---:|:---:|
| Consulter les trajets | Oui | Oui | Oui | Oui |
| Créer une réservation | Non | Oui | Oui | Oui |
| Modifier son profil | Non | Oui | Oui | Oui |
| Gérer les trajets et réservations | Non | Non | Oui | Oui |
| Voir le tableau de bord | Non | Non | Oui | Oui |
| Gérer les comptes utilisateurs | Non | Non | Non | Oui |

Les suppressions sont définitives et demandent une confirmation. Un trajet ayant des réservations ne peut pas être supprimé : son statut doit être passé à « Annulé » pour conserver l’historique.
