<?php

use App\Models\Order;
use App\Models\Shipment;

it('belongs to an order', function () {
    $order = Order::factory()->create();
    $shipment = Shipment::factory()->for($order)->create();

    expect($shipment->order->is($order))->toBeTrue()
        ->and($order->shipments)->toHaveCount(1)
        ->and($shipment->shipped_at)->toBeInstanceOf(DateTimeInterface::class);
});
