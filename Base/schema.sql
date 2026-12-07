PRAGMA foreign_keys = ON;

CREATE TABLE role_utilisateur (
    id_role     INTEGER PRIMARY KEY,
    code_role   TEXT NOT NULL UNIQUE
                CHECK (code_role IN ('VISITEUR', 'UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR')),
    description TEXT NOT NULL
);

CREATE TABLE utilisateur (
    id_utilisateur INTEGER PRIMARY KEY,
    nom_complet    TEXT NOT NULL,
    email          TEXT NOT NULL UNIQUE,
    mot_de_passe   TEXT NOT NULL,
    actif          INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    id_role        INTEGER NOT NULL REFERENCES role_utilisateur(id_role)
);

CREATE TABLE categorie (
    id_categorie INTEGER PRIMARY KEY,
    libelle      TEXT NOT NULL UNIQUE
);

CREATE TABLE article (
    id_article   INTEGER PRIMARY KEY,
    libelle      TEXT NOT NULL UNIQUE,
    prix_ariary  INTEGER NOT NULL CHECK (prix_ariary >= 0),
    est_pack     INTEGER NOT NULL DEFAULT 0 CHECK (est_pack IN (0, 1)),
    id_categorie INTEGER NOT NULL REFERENCES categorie(id_categorie)
);

CREATE TABLE historique_prix_article (
    id_historique INTEGER PRIMARY KEY,
    id_article    INTEGER NOT NULL REFERENCES article(id_article),
    prix_ariary   INTEGER NOT NULL CHECK (prix_ariary >= 0),
    date_debut    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_fin      TEXT,
    CHECK (date_fin IS NULL OR date_fin >= date_debut)
);

CREATE TABLE composition_pack (
    id_pack              INTEGER NOT NULL REFERENCES article(id_article),
    id_article_composant INTEGER NOT NULL REFERENCES article(id_article),
    quantite             INTEGER NOT NULL CHECK (quantite > 0),
    PRIMARY KEY (id_pack, id_article_composant),
    CHECK (id_pack <> id_article_composant)
);

CREATE TABLE client (
    id_client   INTEGER PRIMARY KEY,
    nom         TEXT NOT NULL,
    type_client TEXT NOT NULL
                CHECK (type_client IN ('PARENT', 'ECOLE', 'ETABLISSEMENT', 'AUTRE')),
    contact     TEXT
);

CREATE TABLE vendeur (
    id_vendeur  INTEGER PRIMARY KEY,
    nom_complet TEXT NOT NULL UNIQUE
);

CREATE TABLE caisse (
    id_caisse INTEGER PRIMARY KEY,
    libelle   TEXT NOT NULL UNIQUE
);

CREATE TABLE vente (
    id_vente   INTEGER PRIMARY KEY,
    date_vente TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    canal      TEXT NOT NULL DEFAULT 'CAISSE'
               CHECK (canal IN ('CAISSE', 'TELEPHONE')),
    id_client  INTEGER REFERENCES client(id_client),
    id_vendeur INTEGER NOT NULL REFERENCES vendeur(id_vendeur),
    id_caisse  INTEGER REFERENCES caisse(id_caisse),
    CHECK (
        (canal = 'TELEPHONE' AND id_caisse IS NULL)
        OR (canal = 'CAISSE' AND id_caisse IS NOT NULL)
    )
);

CREATE TABLE ligne_vente (
    id_vente             INTEGER NOT NULL REFERENCES vente(id_vente) ON DELETE CASCADE,
    id_article           INTEGER NOT NULL REFERENCES article(id_article),
    quantite             INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire_ariary INTEGER NOT NULL CHECK (prix_unitaire_ariary >= 0),
    PRIMARY KEY (id_vente, id_article)
);

CREATE TABLE mode_paiement (
    id_mode INTEGER PRIMARY KEY,
    libelle TEXT NOT NULL UNIQUE
);

CREATE TABLE paiement (
    id_paiement    INTEGER PRIMARY KEY,
    id_vente       INTEGER NOT NULL REFERENCES vente(id_vente) ON DELETE CASCADE,
    id_mode        INTEGER NOT NULL REFERENCES mode_paiement(id_mode),
    montant_ariary INTEGER NOT NULL CHECK (montant_ariary > 0),
    date_paiement  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE niveau_scolaire (
    id_niveau INTEGER PRIMARY KEY,
    code      TEXT NOT NULL UNIQUE
);

CREATE TABLE liste_fourniture (
    id_niveau  INTEGER NOT NULL REFERENCES niveau_scolaire(id_niveau) ON DELETE CASCADE,
    id_article INTEGER NOT NULL REFERENCES article(id_article),
    quantite   INTEGER NOT NULL CHECK (quantite > 0),
    PRIMARY KEY (id_niveau, id_article)
);

CREATE TABLE commande (
    id_commande    INTEGER PRIMARY KEY,
    date_commande  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut         TEXT NOT NULL DEFAULT 'EN_COURS'
                   CHECK (statut IN ('EN_COURS', 'VALIDEE', 'LIVREE', 'ANNULEE')),
    id_utilisateur INTEGER NOT NULL REFERENCES utilisateur(id_utilisateur),
    validee_par    INTEGER REFERENCES utilisateur(id_utilisateur)
);

CREATE TABLE ligne_commande (
    id_commande          INTEGER NOT NULL REFERENCES commande(id_commande) ON DELETE CASCADE,
    id_article           INTEGER NOT NULL REFERENCES article(id_article),
    quantite             INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire_ariary INTEGER NOT NULL CHECK (prix_unitaire_ariary >= 0),
    PRIMARY KEY (id_commande, id_article)
);
