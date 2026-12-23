<?php

namespace App\Controller\Admin;

use App\Service\DashboardStatsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;

#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'app_admin_dashboard', methods: ['GET'])]
    public function dashboard(DashboardStatsService $stats, ChartBuilderInterface $charts): Response
    {
        $activities = $stats->bookingsByActivity();
        $plans = $stats->subscriptionsByPlan();
        $days = $stats->dailyActivity();
        $options = ['responsive' => true, 'maintainAspectRatio' => false, 'color' => '#e2e8f0'];
        $scales = [
            'x' => ['ticks' => ['color' => '#cbd5e1'], 'grid' => ['display' => false]],
            'y' => ['beginAtZero' => true, 'ticks' => ['color' => '#cbd5e1', 'precision' => 0], 'grid' => ['color' => '#ffffff18']],
        ];
        $legend = ['position' => 'bottom', 'labels' => ['usePointStyle' => true, 'color' => '#e2e8f0']];

        $bar = $charts->createChart(Chart::TYPE_BAR);
        $bar->setData([
            'labels' => array_column($activities, 'label'),
            'datasets' => [[
                'label' => 'Bookings',
                'data' => array_map('intval', array_column($activities, 'total')),
                'backgroundColor' => '#56d9ff',
                'borderRadius' => 5,
            ]],
        ])->setOptions($options + ['scales' => $scales, 'plugins' => ['legend' => ['display' => false]]]);

        $ring = $charts->createChart(Chart::TYPE_DOUGHNUT);
        $ring->setData([
            'labels' => array_column($plans, 'label'),
            'datasets' => [[
                'label' => 'Subscriptions',
                'data' => array_map('intval', array_column($plans, 'total')),
                'backgroundColor' => ['#b5fb52', '#56d9ff', '#ff935b', '#b299ff', '#ff658c', '#ffd66b'],
                'borderColor' => '#151923',
            ]],
        ])->setOptions($options + ['plugins' => ['legend' => $legend]]);

        $line = $charts->createChart(Chart::TYPE_LINE);
        $line->setData([
            'labels' => array_column($days, 'label'),
            'datasets' => [
                ['label' => 'Calorie logs', 'data' => array_column($days, 'logs'), 'borderColor' => '#b5fb52', 'backgroundColor' => '#b5fb52'],
                ['label' => 'Bookings', 'data' => array_column($days, 'bookings'), 'borderColor' => '#56d9ff', 'backgroundColor' => '#56d9ff'],
            ],
        ])->setOptions($options + ['scales' => $scales, 'plugins' => ['legend' => $legend]]);

        return $this->render('admin/dashboard.html.twig', [
            'stats' => $stats->totals(),
            'charts' => [
                'Bookings per activity' => $bar,
                'Subscriptions by membership plan' => $ring,
                'Daily activity · Last 7 days' => $line,
            ],
            'bookings' => $stats->recentBookings(),
            'subscriptions' => $stats->recentSubscriptions(),
        ]);
    }
}
