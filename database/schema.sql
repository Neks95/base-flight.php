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

CREATE TABLE IF NOT EXISTS trajets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ville_depart TEXT NOT NULL,
    ville_arrivee TEXT NOT NULL,
    date_depart TEXT NOT NULL,
    prix INTEGER NOT NULL CHECK (prix >= 0),
    vehicule_id INTEGER NOT NULL,
    chauffeur_id INTEGER NOT NULL,
    statut TEXT NOT NULL DEFAULT 'programme'
        CHECK (statut IN ('programme', 'en_cours', 'termine', 'annule')),
    notes TEXT,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (ville_depart <> ville_arrivee),
    FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE RESTRICT,
    FOREIGN KEY (chauffeur_id) REFERENCES chauffeurs(id) ON DELETE RESTRICT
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

CREATE INDEX IF NOT EXISTS idx_trajets_date_depart ON trajets(date_depart);
CREATE INDEX IF NOT EXISTS idx_trajets_statut ON trajets(statut);
CREATE INDEX IF NOT EXISTS idx_trajets_vehicule_id ON trajets(vehicule_id);
CREATE INDEX IF NOT EXISTS idx_trajets_chauffeur_id ON trajets(chauffeur_id);
CREATE INDEX IF NOT EXISTS idx_reservations_trajet_id ON reservations(trajet_id);
CREATE INDEX IF NOT EXISTS idx_reservations_client_id ON reservations(client_id);
CREATE INDEX IF NOT EXISTS idx_reservations_statut ON reservations(statut);
CREATE INDEX IF NOT EXISTS idx_reservations_reserve_le ON reservations(reserve_le);

-- Dernier rempart contre la surréservation, y compris hors de l'application.
CREATE TRIGGER IF NOT EXISTS verifier_capacite_reservation_insert
BEFORE INSERT ON reservations
FOR EACH ROW
WHEN NEW.statut != 'annulee'
    AND (
        SELECT v.nombre_places
        FROM trajets t
        INNER JOIN vehicules v ON v.id = t.vehicule_id
        WHERE t.id = NEW.trajet_id
    ) < COALESCE((
        SELECT SUM(r.nombre_places)
        FROM reservations r
        WHERE r.trajet_id = NEW.trajet_id AND r.statut != 'annulee'
    ), 0) + NEW.nombre_places
BEGIN
    SELECT RAISE(ABORT, 'CAPACITE_RESERVATION_DEPASSEE');
END;

CREATE TRIGGER IF NOT EXISTS verifier_capacite_reservation_update
BEFORE UPDATE OF trajet_id, nombre_places, statut ON reservations
FOR EACH ROW
WHEN NEW.statut != 'annulee'
    AND (
        SELECT v.nombre_places
        FROM trajets t
        INNER JOIN vehicules v ON v.id = t.vehicule_id
        WHERE t.id = NEW.trajet_id
    ) < COALESCE((
        SELECT SUM(r.nombre_places)
        FROM reservations r
        WHERE r.trajet_id = NEW.trajet_id
            AND r.statut != 'annulee'
            AND r.id != OLD.id
    ), 0) + NEW.nombre_places
BEGIN
    SELECT RAISE(ABORT, 'CAPACITE_RESERVATION_DEPASSEE');
END;

CREATE TRIGGER IF NOT EXISTS verifier_capacite_vehicule_trajet
BEFORE UPDATE OF vehicule_id ON trajets
FOR EACH ROW
WHEN (
    SELECT v.nombre_places FROM vehicules v WHERE v.id = NEW.vehicule_id
) < COALESCE((
    SELECT SUM(r.nombre_places)
    FROM reservations r
    WHERE r.trajet_id = OLD.id AND r.statut != 'annulee'
), 0)
BEGIN
    SELECT RAISE(ABORT, 'VEHICULE_TROP_PETIT');
END;
