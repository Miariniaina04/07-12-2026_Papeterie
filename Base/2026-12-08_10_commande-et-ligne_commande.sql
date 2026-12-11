-- À exécuter après la création des tables client, utilisateur et article.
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
    quantite              INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire_ariary INTEGER NOT NULL CHECK (prix_unitaire_ariary >= 0),
    PRIMARY KEY (id_commande, id_article)
);

CREATE INDEX idx_commande_client_date
    ON commande (id_client, date_commande);
CREATE INDEX idx_ligne_commande_article
    ON ligne_commande (id_article);

-- Recalcul du total après INSERT sur ligne_commande
CREATE TRIGGER trg_ligne_commande_insert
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

-- 2. Recalcul après UPDATE sur ligne_commande
CREATE TRIGGER trg_ligne_commande_update
AFTER UPDATE OF id_commande, quantite, prix_unitaire_ariary ON ligne_commande
BEGIN
    UPDATE commande
    SET total_ariary = COALESCE((
        SELECT SUM(quantite * prix_unitaire_ariary)
        FROM ligne_commande
        WHERE id_commande = OLD.id_commande
    ), 0)
    WHERE id_commande = OLD.id_commande;

    UPDATE commande
    SET total_ariary = COALESCE((
        SELECT SUM(quantite * prix_unitaire_ariary)
        FROM ligne_commande
        WHERE id_commande = NEW.id_commande
    ), 0)
    WHERE id_commande = NEW.id_commande;
END;

-- 3. Recalcul après DELETE sur ligne_commande
CREATE TRIGGER trg_ligne_commande_delete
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

--
-- Contrôle des transitions de statut sur commande
CREATE TRIGGER trg_commande_statut_transition
BEFORE UPDATE OF statut ON commande
WHEN OLD.statut <> NEW.statut
BEGIN
    SELECT CASE
        -- Interdire de modifier une commande déjà LIVREE ou ANNULEE
        WHEN OLD.statut IN ('LIVREE', 'ANNULEE') THEN
            RAISE(ABORT, 'Transition interdite : commande déjà clôturée.')
        -- Depuis EN_COURS, on peut uniquement passer à VALIDEE ou ANNULEE
        WHEN OLD.statut = 'EN_COURS' AND NEW.statut NOT IN ('VALIDEE', 'ANNULEE') THEN
            RAISE(ABORT, 'Transition interdite depuis EN_COURS.')
        -- Depuis VALIDEE, on peut uniquement passer à LIVREE ou ANNULEE
        WHEN OLD.statut = 'VALIDEE' AND NEW.statut NOT IN ('LIVREE', 'ANNULEE') THEN
            RAISE(ABORT, 'Transition interdite depuis VALIDEE.')
        -- Obliger validee_par lors du passage à VALIDEE
        WHEN NEW.statut = 'VALIDEE' AND NEW.validee_par IS NULL THEN
            RAISE(ABORT, 'Un valideur (validee_par) est obligatoire pour valider la commande.')
    END;
END;

-- Bloquer la modification des lignes si la commande n'est plus EN_COURS
CREATE TRIGGER trg_verrou_ligne_commande_insert
BEFORE INSERT ON ligne_commande
WHEN (SELECT statut FROM commande WHERE id_commande = NEW.id_commande) <> 'EN_COURS'
BEGIN
    SELECT RAISE(ABORT, 'Impossible de modifier les lignes : la commande n’est plus EN_COURS.');
END;

CREATE TRIGGER trg_verrou_ligne_commande_update
BEFORE UPDATE ON ligne_commande
WHEN (SELECT statut FROM commande WHERE id_commande = OLD.id_commande) <> 'EN_COURS'
  OR (SELECT statut FROM commande WHERE id_commande = NEW.id_commande) <> 'EN_COURS'
BEGIN
    SELECT RAISE(ABORT, 'Impossible de modifier les lignes : la commande n’est plus EN_COURS.');
END;

CREATE TRIGGER trg_verrou_ligne_commande_delete
BEFORE DELETE ON ligne_commande
WHEN (SELECT statut FROM commande WHERE id_commande = OLD.id_commande) <> 'EN_COURS'
BEGIN
    SELECT RAISE(ABORT, 'Impossible de modifier les lignes : la commande n’est plus EN_COURS.');
END;