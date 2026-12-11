<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

final class ClientModel
{
    public const TYPES = ['PARENT', 'ECOLE', 'ETABLISSEMENT', 'AUTRE'];

    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function countAll(): int
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM client');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function paginate(int $limit, int $offset): array
    {
        return $this->db->runQuery(
            'SELECT id_client, nom, type_client, contact
             FROM client
             ORDER BY nom COLLATE NOCASE ASC, id_client ASC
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
            'SELECT id_client, nom, type_client, contact
             FROM client
             WHERE id_client = ?',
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
            'UPDATE client SET nom = ?, type_client = ?, contact = ? WHERE id_client = ?',
            [$nom, $typeClient, $contact, $id]
        );
    }

    public function countLinkedSales(int $id): int
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM vente WHERE id_client = ?',
            [$id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->runQuery('DELETE FROM client WHERE id_client = ?', [$id]);
    }
}
