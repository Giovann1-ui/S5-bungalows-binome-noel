INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES
 (1, 'Ylang',  2, 120000),
 (2, 'Vanille', 4, 180000),
 (3, 'Baobab',  6, 250000);

INSERT INTO fermeture (id_bungalow, debut, fin, motif) VALUES
 (2, '2027-03-01', '2027-03-08', 'Réfection de la toiture');

INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) VALUES
 (1, 'Rakoto Andrianina', 'rakoto@exemple.mg', '2026-03-02', '2026-03-05', 2, 0, 'CONFIRMEE', 360000, 12000, 108000, '2026-02-01'),
 (1, 'Rakoto Andrianina', 'rakoto@exemple.mg', '2026-06-10', '2026-06-13', 2, 0, 'CONFIRMEE', 460800, 12000, 139000, '2026-05-01'),
 (1, 'Rakoto Andrianina', 'rakoto@exemple.mg', '2027-01-10', '2027-01-14', 2, 0, 'CONFIRMEE', 456000, 16000, 137000, '2026-12-01'),
 (1, 'Rasoa Miora', 'rasoa@exemple.mg', '2027-01-14', '2027-01-16', 2, 0, 'CONFIRMEE', 264000, 8000, 80000, '2026-12-05'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2027-02-02', '2027-02-09', 4, 2, 'CONFIRMEE', 1665000, 56000, 500000, '2026-12-10'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2025-08-05', '2025-08-09', 4, 0, 'CONFIRMEE', 1575000, 32000, 473000, '2025-07-01'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2025-11-03', '2025-11-06', 4, 2, 'CONFIRMEE', 900000, 24000, 270000, '2025-10-01'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2026-02-16', '2026-02-19', 3, 1, 'CONFIRMEE', 712500, 18000, 214000, '2026-01-10'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2026-05-11', '2026-05-14', 4, 0, 'CONFIRMEE', 855000, 24000, 257000, '2026-04-01'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2026-09-07', '2026-09-10', 4, 2, 'CONFIRMEE', 1125000, 24000, 338000, '2026-08-01');

-- **Saison**, selon la date de chaque nuit : <br>• **haute (150 %)** : du 15 juillet au 15 septembre, et du 15 décembre au 5 janvier ; <br>• **moyenne (120 %)** : du 1er mai au 14 juillet, et du 16 septembre au 30 novembre ; <br>• **basse (100 %)** : le reste (6 janvier au 30 avril, 1er au 14 décembre). Bornes incluses.
INSERT INTO saison (date_debut, date_fin, pct_prix) VALUES
    ('2026-01-06', '2026-04-30', 100),
    ('2026-05-01', '2026-07-14', 120),
    ('2026-07-15', '2026-09-15', 150),
    ('2026-09-16', '2026-11-30', 120),
    ('2026-12-01', '2026-12-14', 100),
    ('2026-12-15', '2027-01-05', 150);

--
-- nuits → prix de chaque nuit → sous-total
--       → remise de durée ?  remise de fidélité (sauf haute saison) ? → la plus forte
--       → net → taxe → total → acompte