<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

final class ClientModel
{
    public const TYPES = ['PARENT', 'ECOLE', 'ETABLISSEMENT', 'AUTRE'];
    public const SORT_COLUMNS = [
        'nom' => 'c.nom',
        'type' => 'c.type_client',
        'contact' => 'c.contact',
    ];

    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @param array{q: string} $filters
     */
    public function countAll(array $filters = ['q' => '']): int
    {
        [$where, $params] = $this->buildListWhere($filters);

        $conditions = $where === '' ? 'WHERE c.deleted_at IS NULL' : $where . ' AND c.deleted_at IS NULL';

        return (int) $this->db->fetchField('SELECT COUNT(*) FROM client c ' . $conditions, $params);
    }

    /**
     * @param array{q: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public function paginate(
        int $limit,
        int $offset,
        array $filters = ['q' => ''],
        string $sort = 'nom',
        string $direction = 'ASC'
    ): array {
        [$where, $params] = $this->buildListWhere($filters);
        $where = $where === '' ? 'WHERE c.deleted_at IS NULL' : $where . ' AND c.deleted_at IS NULL';
        $sortColumn = self::SORT_COLUMNS[$sort] ?? self::SORT_COLUMNS['nom'];
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        return $this->db->runQuery(
            'SELECT c.id_client, c.nom, c.type_client, c.contact
             FROM client c
             ' . $where . '
             ORDER BY ' . $sortColumn . ' COLLATE NOCASE ' . $direction . ',
                      c.id_client ASC
             LIMIT ? OFFSET ?',
            array_merge($params, [$limit, $offset])
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array{q: string} $filters
     * @return array{0: string, 1: array<int, string>}
     */
    private function buildListWhere(array $filters): array
    {
        $query = trim($filters['q']);
        if ($query === '') {
            return ['', []];
        }

        $pattern = '%' . $query . '%';

        return [
            'WHERE (c.nom LIKE ? OR c.type_client LIKE ? OR c.contact LIKE ?)',
            [$pattern, $pattern, $pattern],
        ];
    }

    public static function normalizeSort(string $sort): string
    {
        return isset(self::SORT_COLUMNS[$sort]) ? $sort : 'nom';
    }

    /**
     * @return array<int, array{id_client: int, nom: string, deleted_at: string}>
     */
    public function paginateArchived(): array
    {
        return $this->db->runQuery(
            'SELECT id_client, nom, deleted_at
             FROM client
             WHERE deleted_at IS NOT NULL
             ORDER BY deleted_at DESC, nom COLLATE NOCASE ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $row = $this->db->runQuery(
            'SELECT id_client, nom, type_client, contact
             FROM client
             WHERE id_client = ? AND deleted_at IS NULL',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findArchivedById(int $id): ?array
    {
        $row = $this->db->runQuery(
            'SELECT id_client, nom, type_client, contact, deleted_at
             FROM client
             WHERE id_client = ? AND deleted_at IS NOT NULL',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function create(string $nom, string $typeClient, ?string $contact): int
    {
        $this->db->runQuery(
            'INSERT INTO client (nom, type_client, contact) VALUES (?, ?, ?)',
            [$nom, $typeClient, $contact]
        );

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $nom, string $typeClient, ?string $contact): void
    {
        $this->db->runQuery(
            'UPDATE client SET nom = ?, type_client = ?, contact = ?
             WHERE id_client = ? AND deleted_at IS NULL',
            [$nom, $typeClient, $contact, $id]
        );
    }

    public function countReferences(int $id): int
    {
        return (int) $this->db->fetchField(
            'SELECT (SELECT COUNT(*) FROM vente WHERE id_client = ?)
                  + (SELECT COUNT(*) FROM commande WHERE id_client = ?)',
            [$id, $id]
        );
    }

    public function archive(int $id): bool
    {
        $statement = $this->db->runQuery(
            'UPDATE client SET deleted_at = CURRENT_TIMESTAMP
             WHERE id_client = ? AND deleted_at IS NULL',
            [$id]
        );

        return $statement->rowCount() === 1;
    }

    public function restore(int $id): bool
    {
        $statement = $this->db->runQuery(
            'UPDATE client SET deleted_at = NULL
             WHERE id_client = ? AND deleted_at IS NOT NULL',
            [$id]
        );

        return $statement->rowCount() === 1;
    }

    public function purge(int $id): bool
    {
        $statement = $this->db->runQuery(
            'DELETE FROM client
             WHERE id_client = ? AND deleted_at IS NOT NULL
               AND NOT EXISTS (SELECT 1 FROM vente WHERE id_client = ?)
               AND NOT EXISTS (SELECT 1 FROM commande WHERE id_client = ?)',
            [$id, $id, $id]
        );

        return $statement->rowCount() === 1;
    }
}
