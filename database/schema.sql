PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_complet TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    telephone TEXT,
    password TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN ('visiteur', 'utilisateur', 'gestionnaire', 'administrateur')),
    notifications_email INTEGER NOT NULL DEFAULT 1 CHECK (notifications_email IN (0, 1)),
    inscrit_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reset_token TEXT,
    reset_expires_at TEXT,
    email_verified_at TEXT,
    pending_email TEXT,
    email_verification_token TEXT,
    email_verification_token_expires_at TEXT
);

CREATE TABLE IF NOT EXISTS password_reset_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_password_reset_requests_email ON password_reset_requests(email);
CREATE INDEX IF NOT EXISTS idx_password_reset_requests_created_at ON password_reset_requests(created_at);

CREATE TABLE IF NOT EXISTS email_verification_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_email_verification_requests_email ON email_verification_requests(email);
CREATE INDEX IF NOT EXISTS idx_email_verification_requests_created_at ON email_verification_requests(created_at);

CREATE TABLE IF NOT EXISTS clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_complet TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    telephone TEXT NOT NULL,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE TABLE IF NOT EXISTS chauffeurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_complet TEXT NOT NULL,
    telephone TEXT NOT NULL,
    numero_permis TEXT NOT NULL UNIQUE,
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    deleted_at TEXT
);

CREATE TABLE IF NOT EXISTS categorie_vehicules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    libelle TEXT NOT NULL UNIQUE,
    description TEXT,
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1))
);

CREATE TABLE IF NOT EXISTS vehicules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    categorie_vehicule_id INTEGER NOT NULL,
    immatriculation TEXT NOT NULL UNIQUE,
    marque TEXT NOT NULL,
    modele TEXT NOT NULL,
    nombre_places INTEGER NOT NULL CHECK (nombre_places > 0),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    deleted_at TEXT,
    FOREIGN KEY (categorie_vehicule_id) REFERENCES categorie_vehicules(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS villes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS statuts_trajet (
    code TEXT PRIMARY KEY,
    libelle TEXT NOT NULL UNIQUE,
    ordre INTEGER NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS statuts_reservation (
    code TEXT PRIMARY KEY,
    libelle TEXT NOT NULL UNIQUE,
    ordre INTEGER NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS trajets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ville_depart_id INTEGER NOT NULL,
    ville_arrivee_id INTEGER NOT NULL,
    date_depart TEXT NOT NULL,
    prix_place INTEGER NOT NULL CHECK (prix_place >= 0),
    vehicule_id INTEGER NOT NULL,
    chauffeur_id INTEGER NOT NULL,
    statut_code TEXT NOT NULL DEFAULT 'programme',
    notes TEXT,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT,
    CHECK (ville_depart_id <> ville_arrivee_id),
    FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE RESTRICT,
    FOREIGN KEY (chauffeur_id) REFERENCES chauffeurs(id) ON DELETE RESTRICT,
    FOREIGN KEY (ville_depart_id) REFERENCES villes(id) ON DELETE RESTRICT,
    FOREIGN KEY (ville_arrivee_id) REFERENCES villes(id) ON DELETE RESTRICT,
    FOREIGN KEY (statut_code) REFERENCES statuts_trajet(code) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS reservations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NOT NULL UNIQUE,
    client_id INTEGER NOT NULL,
    cree_par_utilisateur_id INTEGER NOT NULL,
    montant_total INTEGER NOT NULL DEFAULT 0 CHECK (montant_total >= 0),
    statut_code TEXT NOT NULL DEFAULT 'en_attente',
    reserve_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (cree_par_utilisateur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    FOREIGN KEY (statut_code) REFERENCES statuts_reservation(code) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS historique_statuts_reservation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    ancien_statut_code TEXT NOT NULL,
    nouveau_statut_code TEXT NOT NULL,
    utilisateur_id INTEGER NOT NULL,
    change_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE RESTRICT,
    FOREIGN KEY (ancien_statut_code) REFERENCES statuts_reservation(code) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (nouveau_statut_code) REFERENCES statuts_reservation(code) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_historique_statuts_reservation_date
    ON historique_statuts_reservation(reservation_id, change_le, id);

CREATE TABLE IF NOT EXISTS lignes_reservation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    trajet_id INTEGER NOT NULL,
    nombre_places INTEGER NOT NULL CHECK (nombre_places > 0),
    prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0),
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (trajet_id) REFERENCES trajets(id) ON DELETE RESTRICT,
    UNIQUE (reservation_id, trajet_id)
);

CREATE INDEX IF NOT EXISTS idx_vehicules_categorie ON vehicules(categorie_vehicule_id);
CREATE INDEX IF NOT EXISTS idx_trajets_date_depart ON trajets(date_depart);
CREATE INDEX IF NOT EXISTS idx_trajets_statut ON trajets(statut_code);
CREATE INDEX IF NOT EXISTS idx_trajets_deleted ON trajets(deleted_at);
CREATE INDEX IF NOT EXISTS idx_trajets_vehicule ON trajets(vehicule_id);
CREATE INDEX IF NOT EXISTS idx_trajets_chauffeur ON trajets(chauffeur_id);
CREATE INDEX IF NOT EXISTS idx_reservations_client ON reservations(client_id);
CREATE INDEX IF NOT EXISTS idx_reservations_createur ON reservations(cree_par_utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_reservations_statut ON reservations(statut_code);
CREATE INDEX IF NOT EXISTS idx_reservations_date ON reservations(reserve_le);
CREATE INDEX IF NOT EXISTS idx_reservations_deleted ON reservations(deleted_at);
CREATE INDEX IF NOT EXISTS idx_lignes_reservation_reservation ON lignes_reservation(reservation_id);
CREATE INDEX IF NOT EXISTS idx_lignes_reservation_trajet ON lignes_reservation(trajet_id);

-- La capacite est controlee a la fois par l'application et par SQLite.
CREATE TRIGGER IF NOT EXISTS verifier_capacite_ligne_insert
BEFORE INSERT ON lignes_reservation
FOR EACH ROW
WHEN EXISTS (
    SELECT 1 FROM reservations r
    WHERE r.id = NEW.reservation_id
      AND r.deleted_at IS NULL
      AND r.statut_code IN ('en_attente', 'confirmee')
) AND (
    SELECT v.nombre_places
    FROM trajets t
    INNER JOIN vehicules v ON v.id = t.vehicule_id
    WHERE t.id = NEW.trajet_id
) < COALESCE((
    SELECT SUM(lr.nombre_places)
    FROM lignes_reservation lr
    INNER JOIN reservations r ON r.id = lr.reservation_id
    WHERE lr.trajet_id = NEW.trajet_id
      AND r.deleted_at IS NULL
      AND r.statut_code IN ('en_attente', 'confirmee')
), 0) + NEW.nombre_places
BEGIN
    SELECT RAISE(ABORT, 'CAPACITE_RESERVATION_DEPASSEE');
END;

CREATE TRIGGER IF NOT EXISTS verifier_capacite_ligne_update
BEFORE UPDATE OF reservation_id, trajet_id, nombre_places ON lignes_reservation
FOR EACH ROW
WHEN EXISTS (
    SELECT 1 FROM reservations r
    WHERE r.id = NEW.reservation_id
      AND r.deleted_at IS NULL
      AND r.statut_code IN ('en_attente', 'confirmee')
) AND (
    SELECT v.nombre_places
    FROM trajets t
    INNER JOIN vehicules v ON v.id = t.vehicule_id
    WHERE t.id = NEW.trajet_id
) < COALESCE((
    SELECT SUM(lr.nombre_places)
    FROM lignes_reservation lr
    INNER JOIN reservations r ON r.id = lr.reservation_id
    WHERE lr.trajet_id = NEW.trajet_id
      AND lr.id != OLD.id
      AND r.deleted_at IS NULL
      AND r.statut_code IN ('en_attente', 'confirmee')
), 0) + NEW.nombre_places
BEGIN
    SELECT RAISE(ABORT, 'CAPACITE_RESERVATION_DEPASSEE');
END;

CREATE TRIGGER IF NOT EXISTS verifier_capacite_statut_reservation
BEFORE UPDATE OF statut_code, deleted_at ON reservations
FOR EACH ROW
WHEN NEW.deleted_at IS NULL
  AND NEW.statut_code IN ('en_attente', 'confirmee')
  AND EXISTS (
    SELECT 1
    FROM lignes_reservation lr
    INNER JOIN trajets t ON t.id = lr.trajet_id
    INNER JOIN vehicules v ON v.id = t.vehicule_id
    WHERE lr.reservation_id = NEW.id
    GROUP BY lr.trajet_id, v.nombre_places
    HAVING v.nombre_places < COALESCE((
        SELECT SUM(autre.nombre_places)
        FROM lignes_reservation autre
        INNER JOIN reservations r ON r.id = autre.reservation_id
        WHERE autre.trajet_id = lr.trajet_id
          AND r.id != NEW.id
          AND r.deleted_at IS NULL
          AND r.statut_code IN ('en_attente', 'confirmee')
    ), 0) + SUM(lr.nombre_places)
)
BEGIN
    SELECT RAISE(ABORT, 'CAPACITE_RESERVATION_DEPASSEE');
END;

CREATE TRIGGER IF NOT EXISTS verifier_capacite_vehicule_trajet
BEFORE UPDATE OF vehicule_id ON trajets
FOR EACH ROW
WHEN (
    SELECT nombre_places FROM vehicules WHERE id = NEW.vehicule_id
) < COALESCE((
    SELECT SUM(lr.nombre_places)
    FROM lignes_reservation lr
    INNER JOIN reservations r ON r.id = lr.reservation_id
    WHERE lr.trajet_id = OLD.id
      AND r.deleted_at IS NULL
      AND r.statut_code IN ('en_attente', 'confirmee')
), 0)
BEGIN
    SELECT RAISE(ABORT, 'VEHICULE_TROP_PETIT');
END;

CREATE TABLE IF NOT EXISTS audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    action TEXT NOT NULL,
    target_table TEXT,
    target_id INTEGER,
    details TEXT,
    ip_address TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_audit_logs_user_id ON audit_logs(user_id);
CREATE INDEX IF NOT EXISTS idx_audit_logs_action ON audit_logs(action);
CREATE INDEX IF NOT EXISTS idx_audit_logs_created_at ON audit_logs(created_at);
