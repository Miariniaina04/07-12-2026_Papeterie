-- =====================================================================
-- Données de test cohérentes (Étapes 1 à 9)
-- =====================================================================

-- Catégories
INSERT INTO categorie (libelle) VALUES
    ('Cahiers'),
    ('Écriture'),
    ('Géométrie'),
    ('Manuels scolaires'),
    ('Bagagerie'),
    ('Packs');

-- Articles de base (Étape 1)
INSERT INTO article (libelle, prix_ariary, est_pack, id_categorie) VALUES
    ('Cahier 100 pages', 1200, FALSE, (SELECT id_categorie FROM categorie WHERE libelle = 'Cahiers')),
    ('Cahier 200 pages', 2000, FALSE, (SELECT id_categorie FROM categorie WHERE libelle = 'Cahiers')),
    ('Stylo à bille bleu', 500, FALSE, (SELECT id_categorie FROM categorie WHERE libelle = 'Écriture')),
    ('Crayon à papier', 300, FALSE, (SELECT id_categorie FROM categorie WHERE libelle = 'Écriture')),
    ('Règle 30 cm', 800, FALSE, (SELECT id_categorie FROM categorie WHERE libelle = 'Géométrie')),
    ('Manuel Mathématiques CM2', 15000, FALSE, (SELECT id_categorie FROM categorie WHERE libelle = 'Manuels scolaires')),
    ('Cartable', 35000, FALSE, (SELECT id_categorie FROM categorie WHERE libelle = 'Bagagerie'));

-- Pack Écolier (Étape 9) : 8 000 Ar (5 cahiers 100p + 2 stylos + 1 règle)
INSERT INTO article (libelle, prix_ariary, est_pack, id_categorie) VALUES
    ('Pack Écolier', 8000, TRUE, (SELECT id_categorie FROM categorie WHERE libelle = 'Packs'));

INSERT INTO composition_pack (id_pack, id_article_composant, quantite)
SELECT
    p.id_article,
    a.id_article,
    c.qte
FROM article p
CROSS JOIN (
    VALUES
        ('Cahier 100 pages', 5),
        ('Stylo à bille bleu', 2),
        ('Règle 30 cm', 1)
) AS c(libelle_art, qte)
JOIN article a ON a.libelle = c.libelle_art
WHERE p.libelle = 'Pack Écolier';

-- Historique des prix initial (Étape 7)
INSERT INTO historique_prix_article (id_article, prix_ariary, date_debut)
SELECT id_article, prix_ariary, '2026-09-01 08:00:00'::TIMESTAMP
FROM article;

-- Vendeurs et caisses (Étape 5)
INSERT INTO vendeur (nom_complet) VALUES
    ('Mamy Andria'),
    ('Voahangy Rabe');

INSERT INTO caisse (libelle) VALUES
    ('Entrée'),
    ('Rayon manuels');

-- Clients connus (Étape 4)
INSERT INTO client (nom, type_client, contact) VALUES
    ('Parent Rakoto', 'PARENT', '034 11 222 33'),
    ('École Primaire Ambohijatovo', 'ECOLE', '032 00 111 22');

-- Modes de paiement (Étape 6)
INSERT INTO mode_paiement (libelle) VALUES
    ('Espèces'),
    ('MVola'),
    ('Orange Money'),
    ('Chèque');

-- Ventes de test (Vente 1 : 7 000 Ar, Vente 2 : 15 000 Ar, Vente 3 : 20 000 Ar)
-- Vente 1 : 5 Cahiers 100p (5 * 1200 = 6000) + 2 Stylos (2 * 500 = 1000) = 7 000 Ar
INSERT INTO vente (date_vente, canal, id_client, id_vendeur, id_caisse)
VALUES (
    '2026-10-05 10:15:00',
    'CAISSE',
    (SELECT id_client FROM client WHERE nom = 'Parent Rakoto'),
    (SELECT id_vendeur FROM vendeur WHERE nom_complet = 'Mamy Andria'),
    (SELECT id_caisse FROM caisse WHERE libelle = 'Entrée')
);

INSERT INTO ligne_vente (id_vente, id_article, quantite, prix_unitaire_ariary)
SELECT 1, id_article, 5, 1200 FROM article WHERE libelle = 'Cahier 100 pages'
UNION ALL
SELECT 1, id_article, 2, 500  FROM article WHERE libelle = 'Stylo à bille bleu';

-- Vente 2 : 1 Manuel CM2 (15 000 Ar), client de passage, vendeuse Voahangy
INSERT INTO vente (date_vente, canal, id_client, id_vendeur, id_caisse)
VALUES (
    '2026-10-06 14:30:00',
    'CAISSE',
    NULL,
    (SELECT id_vendeur FROM vendeur WHERE nom_complet = 'Voahangy Rabe'),
    (SELECT id_caisse FROM caisse WHERE libelle = 'Rayon manuels')
);

INSERT INTO ligne_vente (id_vente, id_article, quantite, prix_unitaire_ariary)
SELECT 2, id_article, 1, 15000 FROM article WHERE libelle = 'Manuel Mathématiques CM2';

-- Vente 3 : École Primaire Ambohijatovo (commande téléphone -> pas de caisse), 25 Cahiers 100p (25 * 800 ou exemple 20 000 Ar)
INSERT INTO vente (date_vente, canal, id_client, id_vendeur, id_caisse)
VALUES (
    '2026-10-08 09:00:00',
    'TELEPHONE',
    (SELECT id_client FROM client WHERE nom = 'École Primaire Ambohijatovo'),
    (SELECT id_vendeur FROM vendeur WHERE nom_complet = 'Mamy Andria'),
    NULL
);

INSERT INTO ligne_vente (id_vente, id_article, quantite, prix_unitaire_ariary)
SELECT 3, id_article, 10, 2000 FROM article WHERE libelle = 'Cahier 200 pages';

-- Paiements (Étape 6)
-- Vente 1 : 7 000 Ar en espèces (soldée)
INSERT INTO paiement (id_vente, id_mode, montant_ariary, date_paiement)
VALUES (1, (SELECT id_mode FROM mode_paiement WHERE libelle = 'Espèces'), 7000, '2026-10-05 10:16:00');

-- Vente 2 : 10 000 Ar MVola + 5 000 Ar Espèces = 15 000 Ar (soldée)
INSERT INTO paiement (id_vente, id_mode, montant_ariary, date_paiement)
VALUES
    (2, (SELECT id_mode FROM mode_paiement WHERE libelle = 'MVola'), 10000, '2026-10-06 14:31:00'),
    (2, (SELECT id_mode FROM mode_paiement WHERE libelle = 'Espèces'), 5000, '2026-10-06 14:31:00');

-- Vente 3 : chèque de 12 000 Ar sur 20 000 Ar (reste 8 000 Ar à payer -> non soldée)
INSERT INTO paiement (id_vente, id_mode, montant_ariary, date_paiement)
VALUES (3, (SELECT id_mode FROM mode_paiement WHERE libelle = 'Chèque'), 12000, '2026-10-08 09:05:00');

-- Niveaux scolaires et listes de fournitures (Étape 8)
INSERT INTO niveau_scolaire (code) VALUES ('CP'), ('CE1'), ('CM2'), ('6e');

-- CP : 6 cahiers 100 pages, 4 crayons, 2 stylos
INSERT INTO liste_fourniture (id_niveau, id_article, quantite)
SELECT n.id_niveau, a.id_article, d.qte
FROM niveau_scolaire n
CROSS JOIN (
    VALUES
        ('Cahier 100 pages', 6),
        ('Crayon à papier', 4),
        ('Stylo à bille bleu', 2)
) AS d(libelle_art, qte)
JOIN article a ON a.libelle = d.libelle_art
WHERE n.code = 'CP';

-- CM2 : 4 cahiers 100 pages, 2 cahiers 200 pages, 4 stylos, 1 règle, 1 manuel CM2
INSERT INTO liste_fourniture (id_niveau, id_article, quantite)
SELECT n.id_niveau, a.id_article, d.qte
FROM niveau_scolaire n
CROSS JOIN (
    VALUES
        ('Cahier 100 pages', 4),
        ('Cahier 200 pages', 2),
        ('Stylo à bille bleu', 4),
        ('Règle 30 cm', 1),
        ('Manuel Mathématiques CM2', 1)
) AS d(libelle_art, qte)
JOIN article a ON a.libelle = d.libelle_art
WHERE n.code = 'CM2';