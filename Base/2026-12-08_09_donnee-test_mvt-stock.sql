INSERT INTO mouvement_stock (id_article, type_mouvement, quantite, date_mouvement, commentaire)
SELECT a.id_article, 'ENTREE',
       CASE WHEN a.libelle = 'Cartable' THEN 20 ELSE 100 END,
       '2026-09-01 08:00:00',
       'Stock initial de démonstration'
FROM article a
WHERE a.est_pack = 0
  AND NOT EXISTS (
      SELECT 1
      FROM mouvement_stock m
      WHERE m.id_article = a.id_article
        AND m.type_mouvement = 'ENTREE'
        AND m.date_mouvement = '2026-09-01 08:00:00'
        AND m.commentaire = 'Stock initial de démonstration'
  );

INSERT INTO mouvement_stock (id_article, type_mouvement, quantite, date_mouvement, id_vente, commentaire)
SELECT lv.id_article, 'SORTIE_VENTE', -lv.quantite, v.date_vente, v.id_vente,
       'Sortie du jeu de démonstration'
FROM ligne_vente lv
JOIN vente v ON v.id_vente = lv.id_vente
JOIN article a ON a.id_article = lv.id_article
WHERE a.est_pack = 0
  AND NOT EXISTS (
      SELECT 1
      FROM mouvement_stock m
      WHERE m.id_article = lv.id_article
        AND m.id_vente = v.id_vente
        AND m.type_mouvement = 'SORTIE_VENTE'
        AND m.commentaire = 'Sortie du jeu de démonstration'
  );
