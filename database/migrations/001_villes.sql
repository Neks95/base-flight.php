-- À exécuter une seule fois sur une base existante après schema.sql.
PRAGMA foreign_keys = OFF;
BEGIN TRANSACTION;

INSERT OR IGNORE INTO villes (nom)
SELECT ville FROM (
    SELECT trim(ville_depart) AS ville FROM trajets
    UNION
    SELECT trim(ville_arrivee) AS ville FROM trajets
) WHERE ville <> '';

CREATE TABLE trajets_migration (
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

INSERT INTO trajets_migration
    (id, ville_depart_id, ville_arrivee_id, date_depart, prix, vehicule_id, chauffeur_id, statut, notes, cree_le, modifie_le)
SELECT t.id, vd.id, va.id, t.date_depart, t.prix, t.vehicule_id, t.chauffeur_id,
       t.statut, t.notes, t.cree_le, t.modifie_le
FROM trajets t
INNER JOIN villes vd ON vd.nom = trim(t.ville_depart)
INNER JOIN villes va ON va.nom = trim(t.ville_arrivee);

DROP TABLE trajets;
ALTER TABLE trajets_migration RENAME TO trajets;
COMMIT;
PRAGMA foreign_keys = ON;
