# TaxiBrousse

Application web de gestion de taxi-brousse construite avec **Flight PHP**, une architecture **MVC**, **SQLite** et **Bootstrap 5**.

## Fonctionnalités

- inscription, connexion et déconnexion avec mots de passe hachés ;
- rôles visiteur, utilisateur, gestionnaire et administrateur ;
- consultation publique des trajets, tarifs, catégories et places disponibles ;
- catégories de véhicules `STANDARD`, `VIP` et `LITE` ;
- statuts normalisés dans `statuts_trajet` et `statuts_reservation` ;
- création et modification des trajets par les gestionnaires et administrateurs ;
- réservations avec **plusieurs lignes de trajets** ;
- prix unitaire copié dans chaque ligne et total recalculé côté serveur ;
- contrôle de la capacité par trajet et requêtes préparées PDO ;
- propriétaire enregistré pour chaque réservation ;
- un utilisateur consulte et modifie uniquement ses propres réservations en attente ;
- pagination, recherche et filtres conservés dans l'adresse ;
- suppression logique avec `deleted_at` et suppression définitive réservée à l'administrateur ;
- tableau de bord avec réservations du jour, réservations en attente, recettes et choix de période ;
- profil, notifications et changement sécurisé du mot de passe ;
- messages de succès et d'erreur, états vides, fil d'Ariane et spinner de soumission.

## Prérequis

- PHP 8.0 ou supérieur ;
- extensions PHP `pdo_sqlite` et `sqlite3` ;
- Composer.

## Installation

```bash
composer install
cp app/config/config_sample.php app/config/config.php
php runway seed
composer start
```

L'application est disponible sur <http://localhost:8000>.

`php runway seed` crée la base si nécessaire, exécute `database/schema.sql`, puis insère les données de `database/seed.sql`.

Pour recréer une base vierge avec le nouveau modèle :

```bash
rm -f database/database.sqlite
php runway seed
```

**Cette commande supprime les données locales existantes.** Le fichier SQLite est ignoré par Git : le schéma et le seed sont les sources versionnées.

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@taxibrousse.mg` | `Admin123!` |
| Gestionnaire | `gestionnaire@taxibrousse.mg` | `Gestionnaire123!` |
| Utilisateur | `employe@taxibrousse.mg` | `Utilisateur123!` |

Ces identifiants servent uniquement à la démonstration locale.

## Modèle de données

| Entité | Rôle |
|---|---|
| `categorie_vehicules` | Catégories Standard, VIP et Lite |
| `vehicules` | Véhicules et capacité, liés à une seule catégorie |
| `statuts_trajet` | `programme`, `en_cours`, `termine`, `annule` |
| `statuts_reservation` | `en_attente`, `confirmee`, `terminee`, `annulee` |
| `trajets` | Produit vendu : un départ avec un prix par place |
| `reservations` | Commande contenant client, créateur, statut et total |
| `lignes_reservation` | Trajet, quantité et prix unitaire copié |

La catégorie d'un trajet est obtenue par `trajet → véhicule → catégorie`. Le stock correspond aux places disponibles : capacité du véhicule moins les lignes actives.

Le total d'une réservation est calculé avec :

```sql
SUM(nombre_places * prix_unitaire)
```

Le prix copié dans une ligne n'est pas modifié lorsque le tarif du trajet change ensuite.

## Suppressions

- La suppression normale renseigne `deleted_at` et masque l'élément dans les listes.
- Une réservation supprimée logiquement conserve ses lignes mais libère ses places.
- La suppression définitive est réservée à l'administrateur.
- La suppression définitive d'une réservation cascade vers ses propres lignes.
- Un trajet présent dans une ligne de réservation ne peut pas être supprimé définitivement.
- Les clés étrangères empêchent la suppression d'une catégorie, d'un véhicule, d'un client ou d'un statut utilisé.

## Structure MVC

```text
app/
├── controllers/   # Routes, validation et droits
├── models/        # Requêtes PDO et accès aux données
├── views/         # Vues PHP et composants Bootstrap
└── config/        # Configuration Flight et services
database/
├── schema.sql     # Tables, clés, contraintes, index et triggers
└── seed.sql       # Données de démonstration multi-lignes
public/
├── assets/        # CSS et JavaScript
└── index.php      # Point d'entrée HTTP
```

## Droits principaux

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|:---:|:---:|:---:|:---:|
| Consulter les trajets | Oui | Oui | Oui | Oui |
| Créer une réservation | Non | Oui | Oui | Oui |
| Consulter ses réservations | Non | Oui | Oui | Oui |
| Modifier ses réservations en attente | Non | Oui | Oui | Oui |
| Gérer tous les trajets et réservations | Non | Non | Oui | Oui |
| Voir le tableau de bord | Non | Non | Oui | Oui |
| Suppression définitive | Non | Non | Non | Oui |
| Gérer les comptes utilisateurs | Non | Non | Non | Oui |

## Vérifications utiles

```bash
find app public -name '*.php' -print0 | xargs -0 -n1 php -l
node --check public/assets/app.js
sqlite3 database/database.sqlite 'PRAGMA integrity_check; PRAGMA foreign_key_check;'
```

Les clés étrangères et `busy_timeout` sont activés dans `app/config/services.php`. Les réservations utilisent une transaction `BEGIN IMMEDIATE`. Des triggers SQLite empêchent également la surréservation ou l'affectation d'un véhicule trop petit. Tracy est configuré en production pour ne pas afficher de détail technique aux utilisateurs.
