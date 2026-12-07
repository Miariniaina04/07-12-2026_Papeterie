-- =====================================================================
-- Papeterie de Hanta — Structure PostgreSQL complète (Étapes 1 à 9)
-- Montants en Ariary (entiers, sans centimes)
-- =====================================================================

-- Étape 2 : Catégories / rayons
CREATE TABLE categorie (
    id_categorie INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    libelle      VARCHAR(80) NOT NULL UNIQUE
);

-- Étapes 1, 2, 7 & 9 : Articles (incluant les packs comme articles)
CREATE TABLE article (
    id_article   INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    libelle      VARCHAR(120) NOT NULL UNIQUE,
    prix_ariary  INTEGER NOT NULL CHECK (prix_ariary >= 0),
    est_pack     BOOLEAN NOT NULL DEFAULT FALSE,
    id_categorie INTEGER NOT NULL REFERENCES categorie(id_categorie)
);

-- Étape 7 (bonus) : Historique des prix par article
CREATE TABLE historique_prix_article (
    id_historique INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_article    INTEGER NOT NULL REFERENCES article(id_article),
    prix_ariary   INTEGER NOT NULL CHECK (prix_ariary >= 0),
    date_debut    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_fin      TIMESTAMP NULL,
    CHECK (date_fin IS NULL OR date_fin >= date_debut)
);

-- Étape 9 : Composition d'un pack (association réflexive sur article)
CREATE TABLE composition_pack (
    id_pack          INTEGER NOT NULL REFERENCES article(id_article),
    id_article_composant INTEGER NOT NULL REFERENCES article(id_article),
    quantite         INTEGER NOT NULL CHECK (quantite > 0),
    PRIMARY KEY (id_pack, id_article_composant),
    CHECK (id_pack <> id_article_composant) -- empêche un pack de se contenir lui-même
);

-- Étape 4 : Clients connus (parents, écoles, établissements)
CREATE TABLE client (
    id_client   INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nom         VARCHAR(150) NOT NULL,
    type_client VARCHAR(40) NOT NULL CHECK (type_client IN ('PARENT', 'ECOLE', 'ETABLISSEMENT', 'AUTRE')),
    contact     VARCHAR(120)
);

-- Étape 5 : Vendeurs et caisses
CREATE TABLE vendeur (
    id_vendeur  INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nom_complet VARCHAR(120) NOT NULL UNIQUE
);

CREATE TABLE caisse (
    id_caisse INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    libelle   VARCHAR(80) NOT NULL UNIQUE
);

-- Étapes 3, 4 & 5 : Ventes (client facultatif, caisse facultative pour commandes téléphone)
CREATE TABLE vente (
    id_vente   INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    date_vente TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    canal      VARCHAR(30) NOT NULL DEFAULT 'CAISSE' CHECK (canal IN ('CAISSE', 'TELEPHONE')),
    id_client  INTEGER NULL REFERENCES client(id_client),
    id_vendeur INTEGER NOT NULL REFERENCES vendeur(id_vendeur),
    id_caisse  INTEGER NULL REFERENCES caisse(id_caisse),
    CHECK (
        (canal = 'TELEPHONE' AND id_caisse IS NULL)
        OR (canal = 'CAISSE' AND id_caisse IS NOT NULL)
    )
);

-- Étapes 3 & 7 : Lignes de vente (prix_unitaire figé au moment de la vente)
CREATE TABLE ligne_vente (
    id_vente             INTEGER NOT NULL REFERENCES vente(id_vente) ON DELETE CASCADE,
    id_article           INTEGER NOT NULL REFERENCES article(id_article),
    quantite             INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire_ariary INTEGER NOT NULL CHECK (prix_unitaire_ariary >= 0),
    PRIMARY KEY (id_vente, id_article)
);

-- Étape 6 : Modes et enregistrements de paiements (multiples / échelonnés)
CREATE TABLE mode_paiement (
    id_mode INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    libelle VARCHAR(40) NOT NULL UNIQUE
);

CREATE TABLE paiement (
    id_paiement     INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_vente        INTEGER NOT NULL REFERENCES vente(id_vente) ON DELETE CASCADE,
    id_mode         INTEGER NOT NULL REFERENCES mode_paiement(id_mode),
    montant_ariary  INTEGER NOT NULL CHECK (montant_ariary > 0),
    date_paiement   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Étape 8 : Niveaux scolaires et listes de fournitures
CREATE TABLE niveau_scolaire (
    id_niveau INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    code      VARCHAR(20) NOT NULL UNIQUE -- CP, CE1, CM2, 6e
);

CREATE TABLE liste_fourniture (
    id_niveau  INTEGER NOT NULL REFERENCES niveau_scolaire(id_niveau) ON DELETE CASCADE,
    id_article INTEGER NOT NULL REFERENCES article(id_article),
    quantite   INTEGER NOT NULL CHECK (quantite > 0),
    PRIMARY KEY (id_niveau, id_article)
);