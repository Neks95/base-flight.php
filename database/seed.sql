PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;

-- Comptes de demonstration : Admin123!, Gestionnaire123! et Utilisateur123!
INSERT OR IGNORE INTO utilisateurs (id, nom_complet, email, telephone, password, role, email_verified_at) VALUES
    (1, 'Administrateur TaxiBrousse', 'admin@taxibrousse.mg', '+261 34 00 000 01', '$2y$10$Stu0iVRbF5rGKx1dvpPxouKTWMh2nafx6jI3agQltiWmZ.w6M6fPy', 'administrateur', CURRENT_TIMESTAMP),
    (2, 'Gestionnaire TaxiBrousse', 'gestionnaire@taxibrousse.mg', '+261 34 00 000 02', '$2y$10$5itgPB9Ot2JYUQZWcujk1uqbr/4QUejlpXvgCabWvhErDzZBgZo86', 'gestionnaire', CURRENT_TIMESTAMP),
    (3, 'Employe TaxiBrousse', 'employe@taxibrousse.mg', '+261 34 00 000 03', '$2y$10$smEvCusfa/ZwIpuQCh3UQOg8H.LUzRD1DPA73zd0n1IgRabmFbXvC', 'utilisateur', CURRENT_TIMESTAMP);

INSERT OR IGNORE INTO categorie_vehicules (id, code, libelle, description) VALUES
    (1, 'STANDARD', 'Standard', 'Service interurbain classique.'),
    (2, 'VIP', 'VIP', 'Vehicule plus confortable et prestations premium.'),
    (3, 'LITE', 'Lite', 'Formule economique pour les petits budgets.');

INSERT OR IGNORE INTO chauffeurs (id, nom_complet, telephone, numero_permis) VALUES
    (1, 'Jean Rakoto', '+261 34 11 111 11', 'MG-PRO-1001'),
    (2, 'Hery Ranaivo', '+261 34 22 222 22', 'MG-PRO-1002'),
    (3, 'Mamy Andrianina', '+261 34 33 333 33', 'MG-PRO-1003'),
    (4, 'Soa Rasoa', '+261 34 44 444 44', 'MG-PRO-1004');

INSERT OR IGNORE INTO vehicules (id, categorie_vehicule_id, immatriculation, marque, modele, nombre_places) VALUES
    (1, 1, 'TBA 1001', 'Toyota', 'Hiace', 15),
    (2, 2, 'TBA 1002', 'Mercedes', 'Sprinter', 18),
    (3, 3, 'TBA 1003', 'Renault', 'Trafic', 12),
    (4, 1, 'TBA 1004', 'Toyota', 'Hiace', 15);

INSERT OR IGNORE INTO villes (id, nom) VALUES
    (1, 'Antananarivo'),
    (2, 'Antsirabe'),
    (3, 'Fianarantsoa'),
    (4, 'Moramanga'),
    (5, 'Toamasina');

INSERT OR IGNORE INTO statuts_trajet (code, libelle, ordre) VALUES
    ('programme', 'Programme', 1),
    ('en_cours', 'En cours', 2),
    ('termine', 'Termine', 3),
    ('annule', 'Annule', 4);

INSERT OR IGNORE INTO statuts_reservation (code, libelle, ordre) VALUES
    ('en_attente', 'En attente', 1),
    ('confirmee', 'Confirmee', 2),
    ('terminee', 'Terminee', 3),
    ('annulee', 'Annulee', 4);

INSERT OR IGNORE INTO trajets
    (id, ville_depart_id, ville_arrivee_id, date_depart, prix_place, vehicule_id, chauffeur_id, statut_code, notes)
VALUES
    (1, 1, 2, datetime('now', '+1 day', '+2 hours'), 20000, 1, 1, 'programme', 'Depart depuis la gare routiere d''Ampasampito.'),
    (2, 1, 3, datetime('now', '+2 days', '+4 hours'), 60000, 2, 2, 'programme', 'Presence demandee 30 minutes avant le depart.'),
    (3, 2, 1, datetime('now', '+3 days', '+1 hour'), 20000, 3, 3, 'programme', NULL),
    (4, 1, 4, datetime('now', '-1 day'), 15000, 4, 4, 'termine', NULL),
    (5, 3, 1, datetime('now', '+4 days'), 60000, 2, 2, 'annule', 'Trajet annule pour maintenance du vehicule.'),
    (6, 1, 5, datetime('now', '+5 days'), 50000, 2, 1, 'programme', 'Trajet VIP avec bagages limites.');

INSERT OR IGNORE INTO clients (id, nom_complet, email, telephone) VALUES
    (1, 'Naina Randria', 'naina@exemple.mg', '+261 32 01 001 01'),
    (2, 'Miora Ravelo', 'miora@exemple.mg', '+261 32 01 002 02'),
    (3, 'Toky Rabearison', 'toky@exemple.mg', '+261 32 01 003 03'),
    (4, 'Voahangy Andry', 'voahangy@exemple.mg', '+261 32 01 004 04'),
    (5, 'Tiana Herizo', 'tiana@exemple.mg', '+261 32 01 005 05');

INSERT OR IGNORE INTO reservations
    (id, reference, client_id, cree_par_utilisateur_id, montant_total, statut_code, reserve_le)
VALUES
    (1, 'TB-DEMO-001', 1, 3, 100000, 'confirmee', datetime('now', '-5 days')),
    (2, 'TB-DEMO-002', 2, 3, 20000, 'en_attente', datetime('now', '-4 days')),
    (3, 'TB-DEMO-003', 3, 2, 180000, 'confirmee', datetime('now', '-3 days')),
    (4, 'TB-DEMO-004', 4, 3, 120000, 'annulee', datetime('now', '-2 days')),
    (5, 'TB-DEMO-005', 5, 2, 20000, 'confirmee', datetime('now', '-1 day')),
    (6, 'TB-DEMO-006', 1, 2, 30000, 'terminee', datetime('now', '-2 days')),
    (7, 'TB-DEMO-007', 2, 2, 15000, 'terminee', datetime('now')),
    (8, 'TB-DEMO-008', 3, 3, 60000, 'confirmee', datetime('now'));

INSERT OR IGNORE INTO lignes_reservation
    (id, reservation_id, trajet_id, nombre_places, prix_unitaire)
VALUES
    (1, 1, 1, 2, 20000),
    (2, 1, 2, 1, 60000),
    (3, 2, 1, 1, 20000),
    (4, 3, 2, 3, 60000),
    (5, 4, 2, 2, 60000),
    (6, 5, 3, 1, 20000),
    (7, 6, 4, 2, 15000),
    (8, 7, 4, 1, 15000),
    (9, 8, 1, 1, 20000),
    (10, 8, 3, 2, 20000);

COMMIT;
