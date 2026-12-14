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
    id_categorie INTEGER NOT NULL REFERENCES categorie(id_categorie),
    deleted_at   TEXT
);

CREATE INDEX idx_article_deleted_at ON article (deleted_at);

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
    contact     TEXT,
    deleted_at  TEXT
);

CREATE INDEX idx_client_deleted_at ON client (deleted_at);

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
    total_ariary   INTEGER NOT NULL DEFAULT 0 CHECK (total_ariary >= 0),
    id_client      INTEGER REFERENCES client(id_client),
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

CREATE INDEX idx_commande_client_date
    ON commande (id_client, date_commande);
CREATE INDEX idx_ligne_commande_article
    ON ligne_commande (id_article);

CREATE TRIGGER trg_ligne_commande_total_insert
AFTER INSERT ON ligne_commande
BEGIN
    UPDATE commande
    SET total_ariary = COALESCE((
        SELECT SUM(quantite * prix_unitaire_ariary)
        FROM ligne_commande
        WHERE id_commande = NEW.id_commande
    ), 0)
    WHERE id_commande = NEW.id_commande;
END;

CREATE TRIGGER trg_ligne_commande_total_update
AFTER UPDATE OF id_commande, quantite, prix_unitaire_ariary ON ligne_commande
BEGIN
    UPDATE commande
    SET total_ariary = COALESCE((
        SELECT SUM(quantite * prix_unitaire_ariary)
        FROM ligne_commande
        WHERE id_commande = commande.id_commande
    ), 0)
    WHERE id_commande IN (OLD.id_commande, NEW.id_commande);
END;

CREATE TRIGGER trg_ligne_commande_total_delete
AFTER DELETE ON ligne_commande
BEGIN
    UPDATE commande
    SET total_ariary = COALESCE((
        SELECT SUM(quantite * prix_unitaire_ariary)
        FROM ligne_commande
        WHERE id_commande = OLD.id_commande
    ), 0)
    WHERE id_commande = OLD.id_commande;
END;

CREATE TRIGGER trg_commande_statut_transition
BEFORE UPDATE OF statut ON commande
WHEN OLD.statut <> NEW.statut
BEGIN
    SELECT CASE
        WHEN OLD.statut IN ('LIVREE', 'ANNULEE') THEN
            RAISE(ABORT, 'Transition interdite : commande déjà clôturée.')
        WHEN OLD.statut = 'EN_COURS' AND NEW.statut NOT IN ('VALIDEE', 'ANNULEE') THEN
            RAISE(ABORT, 'Transition interdite depuis EN_COURS.')
        WHEN OLD.statut = 'VALIDEE' AND NEW.statut NOT IN ('LIVREE', 'ANNULEE') THEN
            RAISE(ABORT, 'Transition interdite depuis VALIDEE.')
        WHEN NEW.statut = 'VALIDEE' AND NEW.validee_par IS NULL THEN
            RAISE(ABORT, 'Un valideur est obligatoire pour valider la commande.')
    END;
END;

CREATE TRIGGER trg_ligne_commande_verrou_insert
BEFORE INSERT ON ligne_commande
WHEN (SELECT statut FROM commande WHERE id_commande = NEW.id_commande) <> 'EN_COURS'
BEGIN
    SELECT RAISE(ABORT, 'Impossible de modifier les lignes : la commande n’est plus EN_COURS.');
END;

CREATE TRIGGER trg_ligne_commande_verrou_update
BEFORE UPDATE ON ligne_commande
WHEN (SELECT statut FROM commande WHERE id_commande = OLD.id_commande) <> 'EN_COURS'
  OR (SELECT statut FROM commande WHERE id_commande = NEW.id_commande) <> 'EN_COURS'
BEGIN
    SELECT RAISE(ABORT, 'Impossible de modifier les lignes : la commande n’est plus EN_COURS.');
END;

CREATE TRIGGER trg_ligne_commande_verrou_delete
BEFORE DELETE ON ligne_commande
WHEN (SELECT statut FROM commande WHERE id_commande = OLD.id_commande) <> 'EN_COURS'
BEGIN
    SELECT RAISE(ABORT, 'Impossible de modifier les lignes : la commande n’est plus EN_COURS.');
END;

CREATE TABLE mouvement_stock (
    id_mouvement   INTEGER PRIMARY KEY,
    id_article     INTEGER NOT NULL REFERENCES article(id_article),
    type_mouvement TEXT NOT NULL
                   CHECK (type_mouvement IN ('ENTREE', 'SORTIE_VENTE', 'AJUSTEMENT', 'RETOUR')),
    quantite       INTEGER NOT NULL
                   CHECK (
                       quantite <> 0
                       AND (type_mouvement <> 'ENTREE' OR quantite > 0)
                       AND (type_mouvement <> 'SORTIE_VENTE' OR quantite < 0)
                       AND (type_mouvement <> 'RETOUR' OR quantite > 0)
                   ),
    date_mouvement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_vente       INTEGER REFERENCES vente(id_vente) ON DELETE SET NULL,
    id_utilisateur INTEGER REFERENCES utilisateur(id_utilisateur),
    commentaire    TEXT
);

CREATE INDEX idx_mouvement_stock_article_date
    ON mouvement_stock (id_article, date_mouvement);
CREATE INDEX idx_mouvement_stock_vente_article
    ON mouvement_stock (id_vente, id_article);

CREATE TRIGGER trg_mouvement_stock_article_simple_insert
BEFORE INSERT ON mouvement_stock
WHEN (SELECT est_pack FROM article WHERE id_article = NEW.id_article) <> 0
BEGIN
    SELECT RAISE(ABORT, 'Stock is recorded on simple articles only');
END;

CREATE TRIGGER trg_mouvement_stock_article_simple_update
BEFORE UPDATE OF id_article ON mouvement_stock
WHEN (SELECT est_pack FROM article WHERE id_article = NEW.id_article) <> 0
BEGIN
    SELECT RAISE(ABORT, 'Stock is recorded on simple articles only');
END;

CREATE TRIGGER trg_mouvement_stock_non_negatif_insert
BEFORE INSERT ON mouvement_stock
WHEN COALESCE(
    (SELECT SUM(quantite) FROM mouvement_stock WHERE id_article = NEW.id_article),
    0
) + NEW.quantite < 0
BEGIN
    SELECT RAISE(ABORT, 'Stock cannot be negative');
END;

CREATE TRIGGER trg_mouvement_stock_non_negatif_update
BEFORE UPDATE OF id_article, quantite ON mouvement_stock
WHEN COALESCE(
    (
        SELECT SUM(quantite) FROM mouvement_stock
        WHERE id_article = NEW.id_article AND id_mouvement <> OLD.id_mouvement
    ),
    0
) + NEW.quantite < 0
BEGIN
    SELECT RAISE(ABORT, 'Stock cannot be negative');
END;

CREATE VIEW v_stock_actuel AS
WITH stock_simple AS (
    SELECT id_article, SUM(quantite) AS quantite_disponible
    FROM mouvement_stock
    GROUP BY id_article
)
SELECT
    a.id_article,
    a.libelle,
    a.est_pack,
    COALESCE(s.quantite_disponible, 0) AS quantite_disponible
FROM article a
LEFT JOIN stock_simple s ON s.id_article = a.id_article
WHERE a.est_pack = 0

UNION ALL

SELECT
    p.id_article,
    p.libelle,
    p.est_pack,
    CASE
        WHEN COUNT(cp.id_article_composant) = 0 THEN 0
        ELSE COALESCE(MIN(COALESCE(s.quantite_disponible, 0) / cp.quantite), 0)
    END AS quantite_disponible
FROM article p
LEFT JOIN composition_pack cp ON cp.id_pack = p.id_article
LEFT JOIN stock_simple s ON s.id_article = cp.id_article_composant
WHERE p.est_pack = 1
GROUP BY p.id_article, p.libelle, p.est_pack;
