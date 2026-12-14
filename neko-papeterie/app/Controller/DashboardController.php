<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\DashboardModel;
use DateTimeImmutable;
use flight\Engine;

final class DashboardController
{
    private const MAX_PERIOD_DAYS = 366;

    private Engine $app;
    private DashboardModel $dashboardModel;

    public function __construct(Engine $app, DashboardModel $dashboardModel)
    {
        $this->app = $app;
        $this->dashboardModel = $dashboardModel;
    }

    public function index(): void
    {
        $today = new DateTimeImmutable('today');
        $defaultEnd = $today->format('Y-m-d');
        $defaultStart = $today->modify('first day of this month')->format('Y-m-d');
        $query = $this->app->request()->query;
        $rawStart = $query['date_debut'] ?? null;
        $rawEnd = $query['date_fin'] ?? null;
        $startDate = $this->validDate($rawStart);
        $endDate = $this->validDate($rawEnd);
        $periodError = '';

        if ($rawStart === null && $rawEnd === null) {
            $startDate = $defaultStart;
            $endDate = $defaultEnd;
        } elseif ($startDate === null || $endDate === null) {
            $periodError = 'Choisissez des dates valides pour la période.';
        } elseif ($startDate > $endDate) {
            $periodError = 'La date de début doit précéder ou être égale à la date de fin.';
        } else {
            $start = new DateTimeImmutable($startDate);
            $end = new DateTimeImmutable($endDate);
            if ((int) $start->diff($end)->format('%a') >= self::MAX_PERIOD_DAYS) {
                $periodError = 'La période ne peut pas dépasser 366 jours.';
            }
        }

        if ($periodError !== '') {
            $startDate = $defaultStart;
            $endDate = $defaultEnd;
        }

        $startDate = $startDate ?? $defaultStart;
        $endDate = $endDate ?? $defaultEnd;
        $orderMetrics = $this->dashboardModel->getOrderMetrics($startDate, $endDate);
        $revenueByDay = $this->dashboardModel->getRevenueByDay($startDate, $endDate);
        $trend = $this->buildTrend($startDate, $endDate, $revenueByDay);
        $maxRevenue = max(1, ...array_column($trend, 'revenue'));
        $lastTrendIndex = count($trend) - 1;
        $chartPoints = [];

        foreach ($trend as $index => $point) {
            $x = $lastTrendIndex === 0 ? 400 : (int) round($index * 800 / $lastTrendIndex);
            $y = (int) round(150 - ($point['revenue'] / $maxRevenue) * 125);
            $chartPoints[] = $x . ',' . $y;
        }

        $this->app->render('dashboard/index', [
            'todayOrderCount' => $this->dashboardModel->countOrdersForDay($today->format('Y-m-d')),
            'periodOrderCount' => $orderMetrics['total'],
            'pendingOrderCount' => $orderMetrics['pending'],
            'revenue' => $this->dashboardModel->getRevenue($startDate, $endDate),
            'dateStart' => $startDate,
            'dateEnd' => $endDate,
            'periodError' => $periodError,
            'trend' => $trend,
            'chartPoints' => implode(' ', $chartPoints),
            'chartMaximum' => $maxRevenue,
            'ordersQuery' => http_build_query([
                'date_debut' => $startDate,
                'date_fin' => $endDate,
            ], '', '&', PHP_QUERY_RFC3986),
            'pendingOrdersQuery' => http_build_query([
                'date_debut' => $startDate,
                'date_fin' => $endDate,
                'statut' => 'EN_COURS',
            ], '', '&', PHP_QUERY_RFC3986),
        ]);
    }

    /**
     * @param mixed $value
     */
    private function validDate($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }

    /**
     * @param array<string, int> $revenueByDay
     * @return array<int, array{date: string, label: string, revenue: int}>
     */
    private function buildTrend(string $startDate, string $endDate, array $revenueByDay): array
    {
        $trend = [];
        $day = new DateTimeImmutable($startDate);
        $lastDay = new DateTimeImmutable($endDate);

        while ($day <= $lastDay) {
            $date = $day->format('Y-m-d');
            $trend[] = [
                'date' => $date,
                'label' => $day->format('d/m'),
                'revenue' => $revenueByDay[$date] ?? 0,
            ];
            $day = $day->modify('+1 day');
        }

        return $trend;
    }
}
