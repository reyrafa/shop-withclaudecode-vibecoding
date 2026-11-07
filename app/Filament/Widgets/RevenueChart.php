<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class RevenueChart extends ApexChartWidget
{
    protected static ?string $chartId = 'revenueChart';

    protected static ?string $heading = 'Revenue (last 12 months)';

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        $months = collect(range(11, 0))
            ->map(fn (int $ago) => now()->startOfMonth()->subMonths($ago));

        $totals = Order::query()
            ->where('status', '!=', OrderStatus::Cancelled)
            ->where('created_at', '>=', $months->first())
            ->get(['total', 'created_at'])
            ->groupBy(fn (Order $order) => $order->created_at->format('Y-m'))
            ->map(fn ($orders) => (float) $orders->sum('total'));

        return [
            'chart' => [
                'type' => 'area',
                'height' => 300,
            ],
            'series' => [
                [
                    'name' => 'Revenue (PHP)',
                    'data' => $months
                        ->map(fn ($month) => round($totals->get($month->format('Y-m'), 0), 2))
                        ->all(),
                ],
            ],
            'xaxis' => [
                'categories' => $months->map(fn ($month) => $month->format('M Y'))->all(),
                'labels' => ['style' => ['fontFamily' => 'inherit']],
            ],
            'yaxis' => [
                'labels' => ['style' => ['fontFamily' => 'inherit']],
            ],
            'colors' => ['#16a34a'],
            'stroke' => ['curve' => 'smooth'],
            'dataLabels' => ['enabled' => false],
        ];
    }
}
