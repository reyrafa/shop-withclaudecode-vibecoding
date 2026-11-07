<?php

use App\Filament\Resources\Shipments\Pages\CreateShipment;
use App\Filament\Resources\Shipments\Pages\ListShipments;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create());
});

it('lists shipments and filters by order', function () {
    $shipments = Shipment::factory()->count(3)->create();

    Livewire::test(ListShipments::class)
        ->assertCanSeeTableRecords($shipments)
        ->filterTable('order_id', $shipments->first()->order_id)
        ->assertCanSeeTableRecords($shipments->take(1))
        ->assertCanNotSeeTableRecords($shipments->skip(1));
});

it('creates a shipment', function () {
    $order = Order::factory()->create();

    Livewire::test(CreateShipment::class)
        ->fillForm(['order_id' => $order->id, 'courier' => 'LBC Express', 'tracking_number' => 'LB1234567890'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Shipment::where('tracking_number', 'LB1234567890')->exists())->toBeTrue();
});
