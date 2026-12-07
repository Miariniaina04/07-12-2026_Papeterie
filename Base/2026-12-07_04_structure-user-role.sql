-- =====================================================================
-- Structure complémentaire : Rôles, Utilisateurs et Commandes
-- =====================================================================

CREATE TABLE role_utilisateur (
    id_role     INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    code_role   VARCHAR(30) NOT NULL UNIQUE, -- VISITEUR, UTILISATEUR, GESTIONNAIRE, ADMINISTRATEUR
    description VARCHAR(150) NOT NULL
);

CREATE TABLE utilisateur (
    id_utilisateur INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nom_complet    VARCHAR(120) NOT NULL,
    email          VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe   TEXT NOT NULL, -- stocker un hash (ex. bcrypt / Argon2), jamais en clair
    actif          BOOLEAN NOT NULL DEFAULT TRUE,
    id_role        INTEGER NOT NULL REFERENCES role_utilisateur(id_role)
);

CREATE TABLE commande (
    id_commande     INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    date_commande   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut          VARCHAR(30) NOT NULL DEFAULT 'EN_COURS'
                    CHECK (statut IN ('EN_COURS', 'VALIDEE', 'LIVREE', 'ANNULEE')),
    id_utilisateur  INTEGER NOT NULL REFERENCES utilisateur(id_utilisateur), -- employé / créateur
    validee_par     INTEGER REFERENCES utilisateur(id_utilisateur) -- gestionnaire (facultatif tant que non validée)
);

CREATE TABLE ligne_commande (
    id_commande  INTEGER NOT NULL REFERENCES commande(id_commande) ON DELETE CASCADE,
    id_article   INTEGER NOT NULL REFERENCES article(id_article),
    quantite     INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire_ariary INTEGER NOT NULL CHECK (prix_unitaire_ariary >= 0),
    PRIMARY KEY (id_commande, id_article)
);