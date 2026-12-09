-- Jeu de donnees de performance (10 000 lignes par liste principale).
-- A executer apres schema.sql et seed.sql sur une base de test dediee.
-- Les marqueurs PERF permettent de retrouver les lignes creees par ce script.
PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;

WITH RECURSIVE seq(n) AS (
    SELECT 1
    UNION ALL SELECT n + 1 FROM seq WHERE n < 10000
)
INSERT OR IGNORE INTO utilisateurs (nom_complet, email, telephone, password, role)
SELECT printf('Perf User %05d', n), printf('perf-user-%05d@example.test', n),
       printf('+261 32 90 %05d', n), 'performance-test-only',
       CASE n % 3 WHEN 0 THEN 'gestionnaire' WHEN 1 THEN 'utilisateur' ELSE 'visiteur' END
FROM seq;

WITH RECURSIVE seq(n) AS (
    SELECT 1
    UNION ALL SELECT n + 1 FROM seq WHERE n < 10000
)
INSERT OR IGNORE INTO clients (nom_complet, email, telephone)
SELECT printf('Perf Client %05d', n), printf('perf-client-%05d@example.test', n),
       printf('+261 33 90 %05d', n)
FROM seq;

WITH RECURSIVE seq(n) AS (
    SELECT 1
    UNION ALL SELECT n + 1 FROM seq WHERE n < 10000
)
INSERT OR IGNORE INTO trajets
    (ville_depart_id, ville_arrivee_id, date_depart, prix_place, vehicule_id, chauffeur_id, statut_code, notes)
SELECT
    ((n - 1) % 5) + 1,
    (n % 5) + 1,
    datetime('now', printf('+%d hours', n)),
    10000 + (n % 50000),
    ((n - 1) % 4) + 1,
    ((n - 1) % 4) + 1,
    'programme', printf('Donnee de performance %05d', n)
FROM seq
WHERE NOT EXISTS (
    SELECT 1 FROM trajets t WHERE t.notes = printf('Donnee de performance %05d', n)
);

WITH RECURSIVE seq(n) AS (
    SELECT 1
    UNION ALL SELECT n + 1 FROM seq WHERE n < 10000
)
INSERT OR IGNORE INTO reservations
    (reference, client_id, cree_par_utilisateur_id, montant_total, statut_code, reserve_le)
SELECT
    printf('PERF-REF-%05d', n),
    (SELECT id FROM clients WHERE email = printf('perf-client-%05d@example.test', n)),
    (SELECT id FROM utilisateurs WHERE email = printf('perf-user-%05d@example.test', n)),
    10000 + (n % 50000), 'annulee', datetime('now', printf('-%d hours', n))
FROM seq;

WITH RECURSIVE seq(n) AS (
    SELECT 1
    UNION ALL SELECT n + 1 FROM seq WHERE n < 10000
)
INSERT OR IGNORE INTO lignes_reservation (reservation_id, trajet_id, nombre_places, prix_unitaire)
SELECT
    (SELECT id FROM reservations WHERE reference = printf('PERF-REF-%05d', n)),
    (SELECT id FROM trajets WHERE notes = printf('Donnee de performance %05d', n)),
    1, 10000 + (n % 50000)
FROM seq;

COMMIT;
