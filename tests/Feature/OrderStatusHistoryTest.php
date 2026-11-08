<?php

use App\Actions\PlaceOrder;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;

test('moving an order writes a history row with the actor', function () {
    $admin = User::factory()->create();
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);

    $this->actingAs($admin);
    $order->moveTo(OrderStatus::Paid);

    $history = $order->statusHistories()->sole();

    expect($history->from_status)->toBe(OrderStatus::Pending)
        ->and($history->to_status)->toBe(OrderStatus::Paid)
        ->and($history->user_id)->toBe($admin->id)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);
});

test('the history actor is null when nobody is authenticated', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);

    $order->moveTo(OrderStatus::Cancelled);

    expect($order->statusHistories()->sole()->user_id)->toBeNull();
});

test('an invalid transition throws and writes no history', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Delivered]);

    expect(fn () => $order->moveTo(OrderStatus::Paid))->toThrow(DomainException::class);

    expect($order->statusHistories()->count())->toBe(0)
        ->and($order->fresh()->status)->toBe(OrderStatus::Delivered);
});

test('placing an order records the initial pending history row', function () {
    $customer = User::factory()->create();
    $product = Product::factory()->create(['stock' => 5]);

    $order = app(PlaceOrder::class)->handle($customer, [$product->id => 1], 'Juan Dela Cruz', '123 Rizal Street');

    $history = $order->statusHistories()->sole();

    expect($history->from_status)->toBeNull()
        ->and($history->to_status)->toBe(OrderStatus::Pending);
});

test('status histories are returned newest first', function () {
    $order = Order::factory()->create();
    $oldest = OrderStatusHistory::factory()->for($order)->to(OrderStatus::Pending)->create(['created_at' => now()->subDays(2)]);
    $newest = OrderStatusHistory::factory()->for($order)->from(OrderStatus::Paid)->to(OrderStatus::Shipped)->create(['created_at' => now()]);
    $middle = OrderStatusHistory::factory()->for($order)->from(OrderStatus::Pending)->to(OrderStatus::Paid)->create(['created_at' => now()->subDay()]);

    expect($order->statusHistories->pluck('id')->all())->toBe([$newest->id, $middle->id, $oldest->id]);
});
