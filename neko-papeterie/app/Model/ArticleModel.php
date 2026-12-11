<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;
use Throwable;

final class ArticleModel
{
    public const SORT_COLUMNS = [
        'libelle' => 'a.libelle',
        'categorie' => 'c.libelle',
        'prix' => 'a.prix_ariary',
        'stock' => 's.quantite_disponible',
        'type' => 'a.est_pack',
    ];

    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @param array{q: string, categorie: string} $filters
     */
    public function countAll(array $filters = ['q' => '', 'categorie' => '']): int
    {
        [$where, $params] = $this->buildListWhere($filters);

        return (int) $this->db->fetchField(
            'SELECT COUNT(*)
             FROM article a
             JOIN categorie c ON c.id_categorie = a.id_categorie
             ' . $where,
            $params
        );
    }

    /**
     * @param array{q: string, categorie: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public function paginate(
        int $limit,
        int $offset,
        array $filters = ['q' => '', 'categorie' => ''],
        string $sort = 'libelle',
        string $direction = 'ASC'
    ): array {
        [$where, $params] = $this->buildListWhere($filters);
        $sortColumn = self::SORT_COLUMNS[$sort] ?? self::SORT_COLUMNS['libelle'];
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        return $this->db->runQuery(
            'SELECT a.id_article, a.libelle, a.prix_ariary, a.est_pack,
                    c.libelle AS categorie, s.quantite_disponible AS stock
             FROM article a
             JOIN categorie c ON c.id_categorie = a.id_categorie
             JOIN v_stock_actuel s ON s.id_article = a.id_article
             ' . $where . '
             ORDER BY ' . $sortColumn . ' COLLATE NOCASE ' . $direction . ',
                      a.id_article ASC
             LIMIT ? OFFSET ?',
            array_merge($params, [$limit, $offset])
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array{q: string, categorie: string} $filters
     * @return array{0: string, 1: array<int, int|string>}
     */
    private function buildListWhere(array $filters): array
    {
        $conditions = [];
        $params = [];
        $query = trim($filters['q']);
        if ($query !== '') {
            $conditions[] = '(a.libelle LIKE ? OR c.libelle LIKE ?)';
            $pattern = '%' . $query . '%';
            $params[] = $pattern;
            $params[] = $pattern;
        }

        if ($filters['categorie'] !== '') {
            $conditions[] = 'a.id_categorie = ?';
            $params[] = (int) $filters['categorie'];
        }

        return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $params];
    }

    public static function normalizeSort(string $sort): string
    {
        return isset(self::SORT_COLUMNS[$sort]) ? $sort : 'libelle';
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
