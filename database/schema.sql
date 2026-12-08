PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_complet TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    telephone TEXT,
    password TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN ('visiteur', 'utilisateur', 'gestionnaire', 'administrateur')),
    notifications_email INTEGER NOT NULL DEFAULT 1
        CHECK (notifications_email IN (0, 1)),
    inscrit_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS chauffeurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_complet TEXT NOT NULL,
    telephone TEXT NOT NULL,
    numero_permis TEXT NOT NULL UNIQUE,
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1))
);

CREATE TABLE IF NOT EXISTS vehicules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    immatriculation TEXT NOT NULL UNIQUE,
    marque TEXT NOT NULL,
    modele TEXT NOT NULL,
    nombre_places INTEGER NOT NULL CHECK (nombre_places > 0),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1))
);

CREATE TABLE IF NOT EXISTS villes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS trajets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ville_depart_id INTEGER NOT NULL,
    ville_arrivee_id INTEGER NOT NULL,
    date_depart TEXT NOT NULL,
    prix INTEGER NOT NULL CHECK (prix >= 0),
    vehicule_id INTEGER NOT NULL,
    chauffeur_id INTEGER NOT NULL,
    statut TEXT NOT NULL DEFAULT 'programme'
        CHECK (statut IN ('programme', 'en_cours', 'termine', 'annule')),
    notes TEXT,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (ville_depart_id <> ville_arrivee_id),
    FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE RESTRICT,
    FOREIGN KEY (chauffeur_id) REFERENCES chauffeurs(id) ON DELETE RESTRICT,
    FOREIGN KEY (ville_depart_id) REFERENCES villes(id) ON DELETE RESTRICT,
    FOREIGN KEY (ville_arrivee_id) REFERENCES villes(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_complet TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    telephone TEXT NOT NULL,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS reservations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NOT NULL UNIQUE,
    trajet_id INTEGER NOT NULL,
    client_id INTEGER NOT NULL,
    nombre_places INTEGER NOT NULL CHECK (nombre_places > 0),
    montant_total INTEGER NOT NULL CHECK (montant_total >= 0),
    statut TEXT NOT NULL DEFAULT 'en_attente'
        CHECK (statut IN ('en_attente', 'confirmee', 'annulee')),
    reserve_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trajet_id) REFERENCES trajets(id) ON DELETE RESTRICT,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT
);




