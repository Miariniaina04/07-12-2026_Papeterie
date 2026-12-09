-- Utilisateurs de test (id_role : 2=UTILISATEUR, 3=GESTIONNAIRE, 4=ADMINISTRATEUR)
INSERT OR IGNORE INTO role_utilisateur (id_role, code_role, description) VALUES
    (1, 'VISITEUR', 'Consultation du catalogue public'),
    (2, 'UTILISATEUR', 'Saisie des ventes et commandes'),
    (3, 'GESTIONNAIRE', 'Gestion du catalogue et validation'),
    (4, 'ADMINISTRATEUR', 'Administration des comptes et des rôles');

INSERT OR IGNORE INTO utilisateur (id_utilisateur, nom_complet, email, mot_de_passe, actif, id_role) VALUES
    (1, 'Jean Rabe', 'jean.rabe@papeterie.mg', 'hash_mdp_1', 1, 2),
    (2, 'Lalaina Rasoa', 'lalaina.rasoa@papeterie.mg', 'hash_mdp_2', 1, 3),
    (3, 'Admin Système', 'admin@papeterie.mg', 'hash_mdp_admin', 1, 4);

-- Commandes de test couvrant les différents statuts
INSERT INTO commande (id_commande, date_commande, statut, id_client, id_utilisateur, validee_par) VALUES
    (1, '2026-10-10 08:30:00', 'EN_COURS', 1, 1, NULL),
    (2, '2026-10-10 09:15:00', 'EN_COURS', 2, 1, NULL),
    (3, '2026-10-11 11:00:00', 'EN_COURS', 1, 1, NULL);

-- Lignes de commande (copie du prix_ariary depuis la table article)
-- Note : les triggers recalculent automatiquement total_ariary à chaque insertion
INSERT INTO ligne_commande (id_commande, id_article, quantite, prix_unitaire_ariary)
SELECT 1, id_article, 10, prix_ariary FROM article WHERE id_article = 1; -- 10 x 1200 = 12000

INSERT INTO ligne_commande (id_commande, id_article, quantite, prix_unitaire_ariary)
SELECT 1, id_article, 5, prix_ariary FROM article WHERE id_article = 3;  -- 5 x 500 = 2500 (Total cmd 1 = 14500)

INSERT INTO ligne_commande (id_commande, id_article, quantite, prix_unitaire_ariary)
SELECT 2, id_article, 2, prix_ariary FROM article WHERE id_article = 8;  -- 2 x 8000 = 16000 (Total cmd 2 = 16000)

INSERT INTO ligne_commande (id_commande, id_article, quantite, prix_unitaire_ariary)
SELECT 3, id_article, 1, prix_ariary FROM article WHERE id_article = 7;  -- 1 x 35000 = 35000 (Total cmd 3 = 35000)

-- Simulation des changements de statut sur les commandes 2 et 3
UPDATE commande SET statut = 'VALIDEE', validee_par = 2 WHERE id_commande = 2;
UPDATE commande SET statut = 'VALIDEE', validee_par = 2 WHERE id_commande = 3;
UPDATE commande SET statut = 'LIVREE' WHERE id_commande = 3;

## request de verification
SELECT 
    c.id_commande,
    c.statut,
    c.total_ariary AS total_stocke,
    COALESCE(SUM(lc.quantite * lc.prix_unitaire_ariary), 0) AS total_calcule,
    u.nom_complet AS cree_par,
    v.nom_complet AS valide_par
FROM commande c
JOIN utilisateur u ON u.id_utilisateur = c.id_utilisateur
LEFT JOIN utilisateur v ON v.id_utilisateur = c.validee_par
LEFT JOIN ligne_commande lc ON lc.id_commande = c.id_commande
GROUP BY c.id_commande;