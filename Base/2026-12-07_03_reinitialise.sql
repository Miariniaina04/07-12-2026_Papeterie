-- =====================================================================
-- Réinitialisation des données de test (Étape 1 — PostgreSQL)
-- =====================================================================

TRUNCATE TABLE article RESTART IDENTITY CASCADE;

INSERT INTO article (libelle, prix_ariary) VALUES
    ('Cahier 100 pages', 1200),
    ('Cahier 200 pages', 2000),
    ('Stylo à bille bleu', 500),
    ('Crayon à papier', 300),
    ('Règle 30 cm', 800),
    ('Manuel Mathématiques CM2', 15000),
    ('Cartable', 35000);