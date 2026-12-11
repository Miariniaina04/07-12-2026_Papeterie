CREATE TABLE IF NOT EXISTS mouvement_stock (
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
CREATE INDEX IF NOT EXISTS idx_mouvement_stock_article_date
    ON mouvement_stock (id_article, date_mouvement);
CREATE INDEX IF NOT EXISTS idx_mouvement_stock_vente_article
    ON mouvement_stock (id_vente, id_article);
DROP VIEW IF EXISTS v_stock_actuel;
CREATE VIEW v_stock_actuel AS
WITH stock_simple AS (
    SELECT id_article, SUM(quantite) AS quantite_disponible
    FROM mouvement_stock
    GROUP BY id_article
)
SELECT a.id_article, a.libelle, a.est_pack,
       COALESCE(s.quantite_disponible, 0) AS quantite_disponible
FROM article a
LEFT JOIN stock_simple s ON s.id_article = a.id_article
WHERE a.est_pack = 0
UNION ALL
SELECT p.id_article, p.libelle, p.est_pack,
       CASE
           WHEN COUNT(cp.id_article_composant) = 0 THEN 0
           ELSE COALESCE(MIN(COALESCE(s.quantite_disponible, 0) / cp.quantite), 0)
       END AS quantite_disponible
FROM article p
LEFT JOIN composition_pack cp ON cp.id_pack = p.id_article
LEFT JOIN stock_simple s ON s.id_article = cp.id_article_composant
WHERE p.est_pack = 1
GROUP BY p.id_article, p.libelle, p.est_pack;
CREATE TRIGGER IF NOT EXISTS trg_mouvement_stock_article_simple_insert BEFORE INSERT ON mouvement_stock WHEN (SELECT est_pack FROM article WHERE id_article = NEW.id_article) <> 0 BEGIN SELECT RAISE(ABORT, 'Stock is recorded on simple articles only'); END;
CREATE TRIGGER IF NOT EXISTS trg_mouvement_stock_article_simple_update BEFORE UPDATE OF id_article ON mouvement_stock WHEN (SELECT est_pack FROM article WHERE id_article = NEW.id_article) <> 0 BEGIN SELECT RAISE(ABORT, 'Stock is recorded on simple articles only'); END;
CREATE TRIGGER IF NOT EXISTS trg_mouvement_stock_non_negatif_insert BEFORE INSERT ON mouvement_stock WHEN COALESCE((SELECT SUM(quantite) FROM mouvement_stock WHERE id_article = NEW.id_article), 0) + NEW.quantite < 0 BEGIN SELECT RAISE(ABORT, 'Stock cannot be negative'); END;
CREATE TRIGGER IF NOT EXISTS trg_mouvement_stock_non_negatif_update BEFORE UPDATE OF id_article, quantite ON mouvement_stock WHEN COALESCE((SELECT SUM(quantite) FROM mouvement_stock WHERE id_article = NEW.id_article AND id_mouvement <> OLD.id_mouvement), 0) + NEW.quantite < 0 BEGIN SELECT RAISE(ABORT, 'Stock cannot be negative'); END;
