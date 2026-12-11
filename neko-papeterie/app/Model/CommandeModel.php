<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

final class CommandeModel
{
    public const STATUSES = ['EN_COURS', 'VALIDEE', 'LIVREE', 'ANNULEE'];
    public const SORT_COLUMNS = [
        'numero' => 'c.id_commande',
        'date' => 'c.date_commande',
        'client' => 'cl.nom',
        'createur' => 'u.nom_complet',
        'statut' => 'c.statut',
        'total' => 'c.total_ariary',
    ];

    private const TRANSITIONS = [
        'EN_COURS' => ['VALIDEE', 'ANNULEE'],
        'VALIDEE' => ['LIVREE', 'ANNULEE'],
        'LIVREE' => [],
        'ANNULEE' => [],
    ];

    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @param array{q: string, statut: string, date_debut: string, date_fin: string} $filters
     */
    public function countAll(array $filters = [
        'q' => '',
        'statut' => '',
        'date_debut' => '',
        'date_fin' => '',
    ]): int
    {
        [$where, $params] = $this->buildListWhere($filters);

        return (int) $this->db->fetchField(
            'SELECT COUNT(*)
             FROM commande c
             LEFT JOIN client cl ON cl.id_client = c.id_client
             JOIN utilisateur u ON u.id_utilisateur = c.id_utilisateur
             ' . $where,
            $params
        );
    }

    public function isActiveUser(int $userId): bool
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM utilisateur WHERE id_utilisateur = ? AND actif = 1',
            [$userId]
        ) === 1;
    }

    /**
     * @param array{q: string, statut: string, date_debut: string, date_fin: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public function paginate(
        int $limit,
        int $offset,
        array $filters = [
            'q' => '',
            'statut' => '',
            'date_debut' => '',
            'date_fin' => '',
        ],
        string $sort = 'date',
        string $direction = 'DESC'
    ): array {
        [$where, $params] = $this->buildListWhere($filters);
        $sortColumn = self::SORT_COLUMNS[$sort] ?? self::SORT_COLUMNS['date'];
        $direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

        return $this->db->runQuery(
            'SELECT c.id_commande, c.date_commande, c.statut, c.total_ariary,
                    c.id_client, cl.nom AS client_nom,
                    c.id_utilisateur, u.nom_complet AS createur
             FROM commande c
             LEFT JOIN client cl ON cl.id_client = c.id_client
             JOIN utilisateur u ON u.id_utilisateur = c.id_utilisateur
             ' . $where . '
             ORDER BY ' . $sortColumn . ' ' . $direction . ',
                      c.id_commande DESC
             LIMIT ? OFFSET ?',
            array_merge($params, [$limit, $offset])
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array{q: string, statut: string, date_debut: string, date_fin: string} $filters
     * @param array{q: string, statut: string, date_debut: string, date_fin: string} $filters
     * @return array{0: string, 1: array<int, int|string>}
     */
    private function buildListWhere(array $filters): array
    {
        $conditions = [];
        $params = [];
        $query = trim($filters['q']);
        if ($query !== '') {
            $conditions[] = '(CAST(c.id_commande AS TEXT) LIKE ? OR cl.nom LIKE ? OR u.nom_complet LIKE ?)';
            $pattern = '%' . $query . '%';
            $params[] = $pattern;
            $params[] = $pattern;
            $params[] = $pattern;
        }

        if ($filters['statut'] !== '') {
            $conditions[] = 'c.statut = ?';
            $params[] = $filters['statut'];
        }
        if ($filters['date_debut'] !== '') {
            $conditions[] = 'date(c.date_commande) >= date(?)';
            $params[] = $filters['date_debut'];
        }
        if ($filters['date_fin'] !== '') {
            $conditions[] = 'date(c.date_commande) <= date(?)';
            $params[] = $filters['date_fin'];
        }

        return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $params];
    }

    public static function normalizeSort(string $sort): string
    {
        return isset(self::SORT_COLUMNS[$sort]) ? $sort : 'date';
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $row = $this->db->runQuery(
            'SELECT c.id_commande, c.date_commande, c.statut, c.total_ariary,
                    c.id_client, cl.nom AS client_nom, cl.type_client,
                    c.id_utilisateur, u.nom_complet AS createur,
                    c.validee_par, v.nom_complet AS valideur
             FROM commande c
             LEFT JOIN client cl ON cl.id_client = c.id_client
             JOIN utilisateur u ON u.id_utilisateur = c.id_utilisateur
             LEFT JOIN utilisateur v ON v.id_utilisateur = c.validee_par
             WHERE c.id_commande = ?',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findLines(int $id): array
    {
        return $this->db->runQuery(
            'SELECT lc.id_article, a.libelle, lc.quantite,
                    lc.prix_unitaire_ariary,
                    lc.quantite * lc.prix_unitaire_ariary AS sous_total
             FROM ligne_commande lc
             JOIN article a ON a.id_article = lc.id_article
             WHERE lc.id_commande = ?
             ORDER BY a.libelle COLLATE NOCASE ASC, lc.id_article ASC',
            [$id]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int, string>
     */
    public static function allowedTransitions(string $status): array
    {
        return self::TRANSITIONS[$status] ?? [];
    }

    public function changeStatus(int $id, string $newStatus, ?int $actorId): bool
    {
        $currentStatus = $this->db->fetchField(
            'SELECT statut FROM commande WHERE id_commande = ?',
            [$id]
        );
        if (!is_string($currentStatus)
            || !in_array($newStatus, self::allowedTransitions($currentStatus), true)
            || $actorId === null
            || !$this->isActiveUser($actorId)
        ) {
            return false;
        }

        $statement = $this->db->runQuery(
            'UPDATE commande
             SET statut = ?,
                 validee_par = CASE WHEN ? = \'VALIDEE\' THEN ? ELSE validee_par END
             WHERE id_commande = ? AND statut = ?',
            [$newStatus, $newStatus, $actorId, $id, $currentStatus]
        );

        return $statement->rowCount() === 1;
    }
}
