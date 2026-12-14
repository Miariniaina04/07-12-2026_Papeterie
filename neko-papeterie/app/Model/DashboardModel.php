<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

final class DashboardModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function countOrdersForDay(string $day): int
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM commande WHERE date(date_commande) = date(?)',
            [$day]
        );
    }

    /**
     * @return array{total: int, pending: int}
     */
    public function getOrderMetrics(string $startDate, string $endDate): array
    {
        $row = $this->db->runQuery(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN c.statut = ? THEN 1 ELSE 0 END), 0) AS pending
             FROM commande c
             LEFT JOIN client cl ON cl.id_client = c.id_client
             JOIN utilisateur u ON u.id_utilisateur = c.id_utilisateur
             WHERE date(c.date_commande) BETWEEN date(?) AND date(?)',
            ['EN_COURS', $startDate, $endDate]
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'total' => is_array($row) ? (int) $row['total'] : 0,
            'pending' => is_array($row) ? (int) $row['pending'] : 0,
        ];
    }

    public function getRevenue(string $startDate, string $endDate): int
    {
        return (int) $this->db->fetchField(
            'SELECT COALESCE(SUM(lv.quantite * lv.prix_unitaire_ariary), 0)
             FROM vente v
             JOIN ligne_vente lv ON lv.id_vente = v.id_vente
             WHERE date(v.date_vente) BETWEEN date(?) AND date(?)',
            [$startDate, $endDate]
        );
    }

    /**
     * @return array<string, int>
     */
    public function getRevenueByDay(string $startDate, string $endDate): array
    {
        $rows = $this->db->runQuery(
            'SELECT date(v.date_vente) AS sale_day,
                    SUM(lv.quantite * lv.prix_unitaire_ariary) AS revenue
             FROM vente v
             JOIN ligne_vente lv ON lv.id_vente = v.id_vente
             WHERE date(v.date_vente) BETWEEN date(?) AND date(?)
             GROUP BY date(v.date_vente)
             ORDER BY sale_day ASC',
            [$startDate, $endDate]
        )->fetchAll(PDO::FETCH_ASSOC);

        $revenueByDay = [];
        foreach ($rows as $row) {
            $revenueByDay[(string) $row['sale_day']] = (int) $row['revenue'];
        }

        return $revenueByDay;
    }
}
