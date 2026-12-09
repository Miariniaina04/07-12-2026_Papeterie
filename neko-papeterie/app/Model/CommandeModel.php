<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

final class CommandeModel
{
    public const STATUSES = ['EN_COURS', 'VALIDEE', 'LIVREE', 'ANNULEE'];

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

    public function countAll(): int
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM commande');
    }

    public function isActiveUser(int $userId): bool
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM utilisateur WHERE id_utilisateur = ? AND actif = 1',
            [$userId]
        ) === 1;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function paginate(int $limit, int $offset): array
    {
        return $this->db->runQuery(
            'SELECT c.id_commande, c.date_commande, c.statut, c.total_ariary,
                    c.id_client, cl.nom AS client_nom,
                    c.id_utilisateur, u.nom_complet AS createur
             FROM commande c
             LEFT JOIN client cl ON cl.id_client = c.id_client
             JOIN utilisateur u ON u.id_utilisateur = c.id_utilisateur
             ORDER BY c.date_commande DESC, c.id_commande DESC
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
