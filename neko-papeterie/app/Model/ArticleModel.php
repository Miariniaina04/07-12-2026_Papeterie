<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;
use Throwable;

final class ArticleModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function countAll(): int
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM article');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function paginate(int $limit, int $offset): array
    {
        return $this->db->runQuery(
            'SELECT a.id_article, a.libelle, a.prix_ariary, a.est_pack,
                    c.libelle AS categorie, s.quantite_disponible AS stock
             FROM article a
             JOIN categorie c ON c.id_categorie = a.id_categorie
             JOIN v_stock_actuel s ON s.id_article = a.id_article
             ORDER BY a.libelle COLLATE NOCASE ASC, a.id_article ASC
             LIMIT ? OFFSET ?',
            [$limit, $offset]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $row = $this->db->runQuery(
            'SELECT a.id_article, a.libelle, a.prix_ariary, a.est_pack, a.id_categorie,
                    c.libelle AS categorie, s.quantite_disponible
             FROM article a
             JOIN categorie c ON c.id_categorie = a.id_categorie
             JOIN v_stock_actuel s ON s.id_article = a.id_article
             WHERE a.id_article = ?',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAllCategories(): array
    {
        return $this->db->runQuery(
            'SELECT id_categorie, libelle
             FROM categorie
             ORDER BY libelle COLLATE NOCASE'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countWithLabel(string $label, ?int $exceptId = null): int
    {
        $sql = 'SELECT COUNT(*) FROM article WHERE libelle = ?';
        $params = [$label];
        if ($exceptId !== null) {
            $sql .= ' AND id_article <> ?';
            $params[] = $exceptId;
        }

        return (int) $this->db->fetchField($sql, $params);
    }

    public function categoryExists(int $categoryId): bool
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM categorie WHERE id_categorie = ?',
            [$categoryId]
        ) === 1;
    }

    public function findPackFlag(int $id): ?int
    {
        $packFlag = $this->db->runQuery(
            'SELECT est_pack FROM article WHERE id_article = ?',
            [$id]
        )->fetchColumn();

        return $packFlag === false ? null : (int) $packFlag;
    }

    public function create(
        string $label,
        int $price,
        bool $isPack,
        int $categoryId,
        int $initialStock
    ): int {
        $this->db->beginTransaction();
        try {
            $this->db->runQuery(
                'INSERT INTO article (libelle, prix_ariary, est_pack, id_categorie)
                 VALUES (?, ?, ?, ?)',
                [$label, $price, (int) $isPack, $categoryId]
            );

            $articleId = (int) $this->db->lastInsertId();
            if (!$isPack && $initialStock > 0) {
                $this->recordStockMovement(
                    $articleId,
                    'ENTREE',
                    $initialStock,
                    'Stock initial lors de la création de l’article'
                );
            }

            $this->db->commit();

            return $articleId;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function update(
        int $id,
        string $label,
        int $price,
        bool $isPack,
        int $categoryId,
        int $newStock
    ): void {
        $this->db->beginTransaction();
        try {
            $currentStock = (int) $this->db->fetchField(
                'SELECT quantite_disponible
                 FROM v_stock_actuel
                 WHERE id_article = ?',
                [$id]
            );

            $this->db->runQuery(
                'UPDATE article
                 SET libelle = ?, prix_ariary = ?, est_pack = ?, id_categorie = ?
                 WHERE id_article = ?',
                [$label, $price, (int) $isPack, $categoryId, $id]
            );

            $stockDelta = $newStock - $currentStock;
            if (!$isPack && $stockDelta !== 0) {
                $this->recordStockMovement(
                    $id,
                    'AJUSTEMENT',
                    $stockDelta,
                    'Ajustement manuel du stock'
                );
            }

            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function countReferences(int $articleId): int
    {
        return (int) $this->db->fetchField(
            'SELECT
                (SELECT COUNT(*) FROM historique_prix_article WHERE id_article = ?)
              + (SELECT COUNT(*) FROM composition_pack WHERE id_pack = ? OR id_article_composant = ?)
              + (SELECT COUNT(*) FROM ligne_vente WHERE id_article = ?)
              + (SELECT COUNT(*) FROM liste_fourniture WHERE id_article = ?)
              + (SELECT COUNT(*) FROM ligne_commande WHERE id_article = ?)
              + (SELECT COUNT(*) FROM mouvement_stock WHERE id_article = ?)',
            [$articleId, $articleId, $articleId, $articleId, $articleId, $articleId, $articleId]
        );
    }

    public function delete(int $id): void
    {
        $this->db->runQuery('DELETE FROM article WHERE id_article = ?', [$id]);
    }

    private function recordStockMovement(
        int $articleId,
        string $type,
        int $quantity,
        string $comment
    ): void {
        $this->db->runQuery(
            'INSERT INTO mouvement_stock (id_article, type_mouvement, quantite, commentaire)
             VALUES (?, ?, ?, ?)',
            [$articleId, $type, $quantity, $comment]
        );
    }
}
