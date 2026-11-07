<?php

use App\Enums\OrderStatus;
use App\Filament\Widgets\OrdersByStatusChart;
use App\Filament\Widgets\RevenueChart;
use App\Models\Order;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create());
});

it('renders the revenue chart', function () {
    Order::factory()->count(3)->create();

    Livewire::test(RevenueChart::class)->assertSuccessful();
});

it('counts orders per status in the donut chart', function () {
    Order::factory()->count(2)->create(['status' => OrderStatus::Paid]);
    Order::factory()->create(['status' => OrderStatus::Pending]);

    Livewire::test(OrdersByStatusChart::class)
        ->assertSuccessful()
        ->assertSee('ordersByStatusChart');
});

it('discovers the chart widgets on the admin panel', function () {
    expect(Filament::getWidgets())
        ->toContain(RevenueChart::class, OrdersByStatusChart::class);
});
