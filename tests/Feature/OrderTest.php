<?php

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;

test('an order belongs to a user and has items linked to products', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();
    $order = Order::factory()->for($user)->create();
    $item = OrderItem::factory()->for($order)->for($product)->create();

    expect($order->user->is($user))->toBeTrue()
        ->and($user->orders)->toHaveCount(1)
        ->and($order->items->first()->is($item))->toBeTrue()
        ->and($item->product->is($product))->toBeTrue()
        ->and($product->orderItems)->toHaveCount(1)
        ->and($product->category)->toBeInstanceOf(Category::class);
});

test('order status is cast to the enum and money to two decimals', function () {
    $order = Order::factory()->create(['status' => 'shipped', 'total' => 10]);

    expect($order->fresh()->status)->toBe(OrderStatus::Shipped)
        ->and($order->fresh()->total)->toBe('10.00');
});

test('order items keep their snapshot price when the product price changes', function () {
    $product = Product::factory()->create(['price' => 20]);
    $item = OrderItem::factory()->for($product)->create(['unit_price' => 20]);

    $product->update(['price' => 99]);

    expect($item->fresh()->unit_price)->toBe('20.00');
});

test('deleting an order removes its items', function () {
    $order = Order::factory()->create();
    OrderItem::factory()->for($order)->create();

    $order->delete();

    expect(OrderItem::count())->toBe(0);
});

test('a product that has been ordered cannot be deleted', function () {
    $item = OrderItem::factory()->create();

    $item->product->delete();
})->throws(QueryException::class);

test('a product can only appear once per order', function () {
    $order = Order::factory()->create();
    $product = Product::factory()->create();
    OrderItem::factory()->for($order)->for($product)->create();

    OrderItem::factory()->for($order)->for($product)->create();
})->throws(QueryException::class);

test('recalculating totals applies the coupon discount capped at the subtotal', function () {
    $coupon = Coupon::factory()->create(['discount' => '15.00']);
    $order = Order::factory()->for($coupon)->create();
    OrderItem::factory()->for($order)->create(['line_total' => '100.00']);

    $order->recalculateTotals();

    expect($order->fresh()->subtotal)->toBe('100.00')
        ->and($order->fresh()->discount)->toBe('15.00')
        ->and($order->fresh()->total)->toBe('85.00');

    $coupon->update(['discount' => '500.00']);
    $order->recalculateTotals();

    expect($order->fresh()->discount)->toBe('100.00')
        ->and($order->fresh()->total)->toBe('0.00');
});

test('an order can move to a status allowed by its current one', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);

    $order->moveTo(OrderStatus::Paid);

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
});

test('an order refuses a move its current status does not allow', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);

    expect(fn () => $order->moveTo(OrderStatus::Delivered))->toThrow(DomainException::class)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending);
});
