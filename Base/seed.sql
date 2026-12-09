PRAGMA foreign_keys = ON;
BEGIN;

INSERT INTO role_utilisateur (id_role, code_role, description) VALUES
    (1, 'VISITEUR', 'Consultation du catalogue public'),
    (2, 'UTILISATEUR', 'Saisie des ventes et commandes'),
    (3, 'GESTIONNAIRE', 'Gestion du catalogue et validation'),
    (4, 'ADMINISTRATEUR', 'Administration des comptes et des rôles');

INSERT INTO categorie (id_categorie, libelle) VALUES
    (1, 'Cahiers'),
    (2, 'Écriture'),
    (3, 'Géométrie'),
    (4, 'Manuels scolaires'),
    (5, 'Bagagerie'),
    (6, 'Packs');

INSERT INTO article (id_article, libelle, prix_ariary, est_pack, id_categorie) VALUES
    (1, 'Cahier 100 pages', 1200, 0, 1),
    (2, 'Cahier 200 pages', 2000, 0, 1),
    (3, 'Stylo à bille bleu', 500, 0, 2),
    (4, 'Crayon à papier', 300, 0, 2),
    (5, 'Règle 30 cm', 800, 0, 3),
    (6, 'Manuel Mathématiques CM2', 15000, 0, 4),
    (7, 'Cartable', 35000, 0, 5),
    (8, 'Pack Écolier', 8000, 1, 6);

INSERT INTO composition_pack (id_pack, id_article_composant, quantite) VALUES
    (8, 1, 5),
    (8, 3, 2),
    (8, 5, 1);

INSERT INTO historique_prix_article (id_article, prix_ariary, date_debut)
SELECT id_article, prix_ariary, '2026-09-01 08:00:00'
FROM article;

INSERT INTO vendeur (id_vendeur, nom_complet) VALUES
    (1, 'Mamy Andria'),
    (2, 'Voahangy Rabe');

INSERT INTO caisse (id_caisse, libelle) VALUES
    (1, 'Entrée'),
    (2, 'Rayon manuels');

INSERT INTO client (id_client, nom, type_client, contact) VALUES
    (1, 'Parent Rakoto', 'PARENT', '034 11 222 33'),
    (2, 'École Primaire Ambohijatovo', 'ECOLE', '032 00 111 22');

INSERT INTO mode_paiement (id_mode, libelle) VALUES
    (1, 'Espèces'),
    (2, 'MVola'),
    (3, 'Orange Money'),
    (4, 'Chèque');

INSERT INTO vente (id_vente, date_vente, canal, id_client, id_vendeur, id_caisse) VALUES
    (1, '2026-10-05 10:15:00', 'CAISSE', 1, 1, 1),
    (2, '2026-10-06 14:30:00', 'CAISSE', NULL, 2, 2),
    (3, '2026-10-08 09:00:00', 'TELEPHONE', 2, 1, NULL);

INSERT INTO ligne_vente (id_vente, id_article, quantite, prix_unitaire_ariary) VALUES
    (1, 1, 5, 1200),
    (1, 3, 2, 500),
    (2, 6, 1, 15000),
    (3, 2, 10, 2000);

INSERT INTO paiement (id_vente, id_mode, montant_ariary, date_paiement) VALUES
    (1, 1, 7000, '2026-10-05 10:16:00'),
    (2, 2, 10000, '2026-10-06 14:31:00'),
    (2, 1, 5000, '2026-10-06 14:31:00'),
    (3, 4, 12000, '2026-10-08 09:05:00');

INSERT INTO niveau_scolaire (id_niveau, code) VALUES
    (1, 'CP'),
    (2, 'CE1'),
    (3, 'CM2'),
    (4, '6e');

INSERT INTO liste_fourniture (id_niveau, id_article, quantite) VALUES
    (1, 1, 6),
    (1, 4, 4),
    (1, 3, 2),
    (3, 1, 4),
    (3, 2, 2),
    (3, 3, 4),
    (3, 5, 1),
    (3, 6, 1);

INSERT INTO mouvement_stock (id_article, type_mouvement, quantite, date_mouvement, commentaire)
SELECT
    id_article,
    'ENTREE',
    CASE WHEN libelle = 'Cartable' THEN 20 ELSE 100 END,
    '2026-09-01 08:00:00',
    'Stock initial de démonstration'
FROM article
WHERE est_pack = 0;

INSERT INTO mouvement_stock (id_article, type_mouvement, quantite, date_mouvement, id_vente, commentaire)
SELECT
    lv.id_article,
    'SORTIE_VENTE',
    -lv.quantite,
    v.date_vente,
    v.id_vente,
    'Sortie du jeu de démonstration'
FROM ligne_vente lv
JOIN vente v ON v.id_vente = lv.id_vente
JOIN article a ON a.id_article = lv.id_article
WHERE a.est_pack = 0;

COMMIT;
