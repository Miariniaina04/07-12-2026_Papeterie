-- =====================================================================
-- Étape 1 : Structure initiale simple — Table ARTICLE (PostgreSQL)
-- =====================================================================

CREATE TABLE IF NOT EXISTS article (
    id_article   INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    libelle      VARCHAR(120) NOT NULL UNIQUE,
    prix_ariary  INTEGER NOT NULL CHECK (prix_ariary >= 0)
);