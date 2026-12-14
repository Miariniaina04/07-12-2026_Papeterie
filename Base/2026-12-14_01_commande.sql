PRAGMA foreign_keys = ON;
BEGIN;

-- Crée une commande de test en cours.
INSERT OR IGNORE INTO commande
    (id_commande, date_commande, statut, total_ariary, id_client, id_utilisateur, validee_par)
SELECT
    900001,
    datetime('now', '-1 day'),
    'EN_COURS',
    0,
    (SELECT MIN(id_client) FROM client),
    (SELECT MIN(id_utilisateur) FROM utilisateur WHERE actif = 1),
    NULL
WHERE EXISTS (SELECT 1 FROM client)
  AND EXISTS (SELECT 1 FROM utilisateur WHERE actif = 1);

-- Ajoute 2 unités de l'article 1.
INSERT OR IGNORE INTO ligne_commande
    (id_commande, id_article, quantite, prix_unitaire_ariary)
SELECT
    900001, id_article, 2, prix_ariary
FROM article
WHERE id_article = 1;

-- Ajoute 3 unités de l'article 3.
INSERT OR IGNORE INTO ligne_commande
    (id_commande, id_article, quantite, prix_unitaire_ariary)
SELECT
    900001, id_article, 3, prix_ariary
FROM article
WHERE id_article = 3;

COMMIT;

SELECT
    c.id_commande,
    c.date_commande,
    c.statut,
    cl.nom AS client,
    u.nom_complet AS createur,
    c.total_ariary,
    GROUP_CONCAT(a.libelle || ' x' || lc.quantite, ', ') AS lignes
FROM commande c
LEFT JOIN client cl ON cl.id_client = c.id_client
JOIN utilisateur u ON u.id_utilisateur = c.id_utilisateur
LEFT JOIN ligne_commande lc ON lc.id_commande = c.id_commande
LEFT JOIN article a ON a.id_article = lc.id_article
WHERE c.id_commande = 900001
GROUP BY c.id_commande;

UPDATE utilisateur
SET id_role = (SELECT id_role FROM role_utilisateur WHERE code_role = 'GESTIONNAIRE')
WHERE email = 'test.gestionnaire@example.test';

UPDATE utilisateur
SET id_role = (SELECT id_role FROM role_utilisateur WHERE code_role = 'ADMINISTRATEUR')
WHERE email = 'test.admin@example.test';