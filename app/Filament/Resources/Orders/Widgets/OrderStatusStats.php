<?php

namespace App\Filament\Resources\Orders\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrderStatusStats extends StatsOverviewWidget
{
    protected ?string $heading = 'Orders by status';

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $counts = Order::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return array_map(
            fn (OrderStatus $status): Stat => Stat::make(
                $status->getLabel(),
                (int) $counts->get($status->value, 0),
            )->color($status->getColor()),
            OrderStatus::cases(),
        );
    }
}
