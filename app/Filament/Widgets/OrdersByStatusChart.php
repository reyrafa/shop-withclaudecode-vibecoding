<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class OrdersByStatusChart extends ApexChartWidget
{
    protected static ?string $chartId = 'ordersByStatusChart';

    protected static ?string $heading = 'Orders by status';

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        $counts = Order::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $statuses = OrderStatus::cases();

        return [
            'chart' => [
                'type' => 'donut',
                'height' => 300,
            ],
            'series' => array_map(
                fn (OrderStatus $status) => (int) $counts->get($status->value, 0),
                $statuses,
            ),
            'labels' => array_map(fn (OrderStatus $status) => $status->getLabel(), $statuses),
            'legend' => [
                'position' => 'bottom',
                'labels' => ['fontFamily' => 'inherit'],
            ],
        ];
    }
}
