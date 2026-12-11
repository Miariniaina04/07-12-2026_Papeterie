PRAGMA foreign_keys = ON;

ALTER TABLE commande
    ADD COLUMN total_ariary INTEGER NOT NULL DEFAULT 0 CHECK (total_ariary >= 0);

ALTER TABLE commande
    ADD COLUMN id_client INTEGER REFERENCES client(id_client);

UPDATE commande
SET total_ariary = COALESCE((
    SELECT SUM(quantite * prix_unitaire_ariary)
    FROM ligne_commande
    WHERE ligne_commande.id_commande = commande.id_commande
), 0);

CREATE INDEX IF NOT EXISTS idx_commande_client_date
    ON commande (id_client, date_commande);
CREATE INDEX IF NOT EXISTS idx_ligne_commande_article
    ON ligne_commande (id_article);

CREATE TRIGGER IF NOT EXISTS trg_ligne_commande_total_insert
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

CREATE TRIGGER IF NOT EXISTS trg_ligne_commande_total_update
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

CREATE TRIGGER IF NOT EXISTS trg_ligne_commande_total_delete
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

CREATE TRIGGER IF NOT EXISTS trg_commande_statut_transition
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

CREATE TRIGGER IF NOT EXISTS trg_ligne_commande_verrou_insert
BEFORE INSERT ON ligne_commande
WHEN (SELECT statut FROM commande WHERE id_commande = NEW.id_commande) <> 'EN_COURS'
BEGIN
    SELECT RAISE(ABORT, 'Impossible de modifier les lignes : la commande n’est plus EN_COURS.');
END;

CREATE TRIGGER IF NOT EXISTS trg_ligne_commande_verrou_update
BEFORE UPDATE ON ligne_commande
WHEN (SELECT statut FROM commande WHERE id_commande = OLD.id_commande) <> 'EN_COURS'
  OR (SELECT statut FROM commande WHERE id_commande = NEW.id_commande) <> 'EN_COURS'
BEGIN
    SELECT RAISE(ABORT, 'Impossible de modifier les lignes : la commande n’est plus EN_COURS.');
END;

CREATE TRIGGER IF NOT EXISTS trg_ligne_commande_verrou_delete
BEFORE DELETE ON ligne_commande
WHEN (SELECT statut FROM commande WHERE id_commande = OLD.id_commande) <> 'EN_COURS'
BEGIN
    SELECT RAISE(ABORT, 'Impossible de modifier les lignes : la commande n’est plus EN_COURS.');
END;
