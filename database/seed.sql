PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;

-- Comptes de démonstration : Admin123!, Gestionnaire123! et Utilisateur123!
INSERT OR IGNORE INTO utilisateurs (id, nom_complet, email, telephone, password, role) VALUES
    (1, 'Administrateur TaxiBrousse', 'admin@taxibrousse.mg', '+261 34 00 000 01', '$2y$10$Stu0iVRbF5rGKx1dvpPxouKTWMh2nafx6jI3agQltiWmZ.w6M6fPy', 'administrateur'),
    (2, 'Gestionnaire TaxiBrousse', 'gestionnaire@taxibrousse.mg', '+261 34 00 000 02', '$2y$10$5itgPB9Ot2JYUQZWcujk1uqbr/4QUejlpXvgCabWvhErDzZBgZo86', 'gestionnaire'),
    (3, 'Employé TaxiBrousse', 'employe@taxibrousse.mg', '+261 34 00 000 03', '$2y$10$smEvCusfa/ZwIpuQCh3UQOg8H.LUzRD1DPA73zd0n1IgRabmFbXvC', 'utilisateur');

INSERT OR IGNORE INTO chauffeurs (id, nom_complet, telephone, numero_permis) VALUES
    (1, 'Jean Rakoto', '+261 34 11 111 11', 'MG-PRO-1001'),
    (2, 'Hery Ranaivo', '+261 34 22 222 22', 'MG-PRO-1002'),
    (3, 'Mamy Andrianina', '+261 34 33 333 33', 'MG-PRO-1003'),
    (4, 'Soa Rasoa', '+261 34 44 444 44', 'MG-PRO-1004');

INSERT OR IGNORE INTO vehicules (id, immatriculation, marque, modele, nombre_places) VALUES
    (1, 'TBA 1001', 'Toyota', 'Hiace', 15),
    (2, 'TBA 1002', 'Mercedes', 'Sprinter', 18),
    (3, 'TBA 1003', 'Renault', 'Trafic', 12),
    (4, 'TBA 1004', 'Toyota', 'Hiace', 15);

INSERT OR IGNORE INTO villes (nom) VALUES
    ('Antananarivo'),
    ('Antsirabe'),
    ('Fianarantsoa'),
    ('Moramanga');

INSERT OR IGNORE INTO trajets
    (id, ville_depart_id, ville_arrivee_id, date_depart, prix, vehicule_id, chauffeur_id, statut, notes)
SELECT 1, (SELECT id FROM villes WHERE nom = 'Antananarivo'), (SELECT id FROM villes WHERE nom = 'Antsirabe'), datetime('now', '+1 day', '+2 hours'), 20000, 1, 1, 'programme', 'Départ depuis la gare routière d''Ampasampito'
UNION ALL SELECT 2, (SELECT id FROM villes WHERE nom = 'Antananarivo'), (SELECT id FROM villes WHERE nom = 'Fianarantsoa'), datetime('now', '+2 days', '+4 hours'), 60000, 2, 2, 'programme', 'Présence demandée 30 minutes avant le départ'
UNION ALL SELECT 3, (SELECT id FROM villes WHERE nom = 'Antsirabe'), (SELECT id FROM villes WHERE nom = 'Antananarivo'), datetime('now', '+3 days', '+1 hour'), 20000, 3, 3, 'programme', NULL
UNION ALL SELECT 4, (SELECT id FROM villes WHERE nom = 'Antananarivo'), (SELECT id FROM villes WHERE nom = 'Moramanga'), datetime('now', '-1 day'), 15000, 4, 4, 'termine', NULL
UNION ALL SELECT 5, (SELECT id FROM villes WHERE nom = 'Fianarantsoa'), (SELECT id FROM villes WHERE nom = 'Antananarivo'), datetime('now', '+4 days'), 60000, 2, 2, 'annule', 'Trajet annulé pour maintenance du véhicule';

INSERT OR IGNORE INTO clients (id, nom_complet, email, telephone) VALUES
    (1, 'Naina Randria', 'naina@exemple.mg', '+261 32 01 001 01'),
    (2, 'Miora Ravelo', 'miora@exemple.mg', '+261 32 01 002 02'),
    (3, 'Toky Rabearison', 'toky@exemple.mg', '+261 32 01 003 03'),
    (4, 'Voahangy Andry', 'voahangy@exemple.mg', '+261 32 01 004 04'),
    (5, 'Tiana Herizo', 'tiana@exemple.mg', '+261 32 01 005 05');

INSERT OR IGNORE INTO reservations
    (id, reference, trajet_id, client_id, nombre_places, montant_total, statut, reserve_le)
VALUES
    (1, 'TB-DEMO-001', 1, 1, 2, 40000, 'confirmee', datetime('now', '-5 days')),
    (2, 'TB-DEMO-002', 1, 2, 1, 20000, 'en_attente', datetime('now', '-4 days')),
    (3, 'TB-DEMO-003', 2, 3, 3, 180000, 'confirmee', datetime('now', '-3 days')),
    (4, 'TB-DEMO-004', 2, 4, 2, 120000, 'annulee', datetime('now', '-2 days')),
    (5, 'TB-DEMO-005', 3, 5, 1, 20000, 'confirmee', datetime('now', '-1 day')),
    (6, 'TB-DEMO-006', 4, 1, 2, 30000, 'confirmee', datetime('now', '-2 days')),
    (7, 'TB-DEMO-007', 4, 2, 1, 15000, 'confirmee', datetime('now', '-1 day', '-3 hours'));

COMMIT;
