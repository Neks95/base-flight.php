PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS livres (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titre TEXT NOT NULL,
    auteur TEXT NOT NULL,
    isbn TEXT UNIQUE,
    exemplaires_totaux INTEGER NOT NULL DEFAULT 1 CHECK (exemplaires_totaux >= 0),
    exemplaires_disponibles INTEGER NOT NULL DEFAULT 1 CHECK (exemplaires_disponibles >= 0),
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS membres (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_complet TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    telephone TEXT,
    password TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur' CHECK (role IN ('visiteur', 'utilisateur', 'gestionnaire', 'administrateur')),
    inscrit_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS emprunts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    livre_id INTEGER NOT NULL,
    membre_id INTEGER NOT NULL,
    emprunte_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_retour_prevue TEXT NOT NULL,
    retourne_le TEXT,
    FOREIGN KEY (livre_id) REFERENCES livres(id) ON DELETE RESTRICT,
    FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_emprunts_livre_id ON emprunts(livre_id);
CREATE INDEX IF NOT EXISTS idx_emprunts_membre_id ON emprunts(membre_id);
CREATE INDEX IF NOT EXISTS idx_emprunts_retourne_le ON emprunts(retourne_le);

INSERT INTO livres (titre, auteur, isbn, exemplaires_totaux, exemplaires_disponibles) VALUES
    ('Le Petit Prince', 'Antoine de Saint-Exupéry', '9782070612758', 3, 2),
    ('L''Étranger', 'Albert Camus', '9782070360024', 2, 2);

