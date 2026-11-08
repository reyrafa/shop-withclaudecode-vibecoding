<?php

use App\Enums\OrderStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;

/**
 * Build an order holding one line per [product, quantity] pair.
 *
 * @param  array<int, array{0: Product, 1: int}>  $lines
 */
function orderWithLines(array $lines, OrderStatus $status = OrderStatus::Pending, bool $stockDeducted = false): Order
{
    $order = $stockDeducted
        ? Order::factory()->stockDeducted()->create(['status' => $status])
        : Order::factory()->create(['status' => $status]);

    foreach ($lines as [$product, $quantity]) {
        OrderItem::factory()->for($order)->for($product)->create(['quantity' => $quantity]);
    }

    return $order;
}

test('paying an order deducts stock and sets stock_deducted_at', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $order = orderWithLines([[$product, 3]]);

    $order->moveTo(OrderStatus::Paid);

    expect($product->fresh()->stock)->toBe(7)
        ->and($order->fresh()->stock_deducted_at)->not->toBeNull()
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);
});

test('cancelling a paid order restores stock and clears the timestamp', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $order = orderWithLines([[$product, 3]]);

    $order->moveTo(OrderStatus::Paid);
    $order->moveTo(OrderStatus::Cancelled);

    expect($product->fresh()->stock)->toBe(10)
        ->and($order->fresh()->stock_deducted_at)->toBeNull()
        ->and($order->fresh()->status)->toBe(OrderStatus::Cancelled);
});

test('cancelling a pending order leaves stock untouched', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $order = orderWithLines([[$product, 3]]);

    $order->moveTo(OrderStatus::Cancelled);

    expect($product->fresh()->stock)->toBe(10)
        ->and($order->fresh()->stock_deducted_at)->toBeNull();
});

test('paying with insufficient stock throws and changes nothing', function () {
    $product = Product::factory()->create(['stock' => 2]);
    $order = orderWithLines([[$product, 3]]);

    expect(fn () => $order->moveTo(OrderStatus::Paid))->toThrow(InsufficientStockException::class);

    expect($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($order->fresh()->stock_deducted_at)->toBeNull()
        ->and($order->statusHistories()->count())->toBe(0)
        ->and($product->fresh()->stock)->toBe(2);
});

test('the insufficient stock exception is a domain exception naming the product', function () {
    $product = Product::factory()->create(['name' => 'Scarce Widget', 'stock' => 1]);
    $order = orderWithLines([[$product, 2]]);

    expect(fn () => $order->moveTo(OrderStatus::Paid))
        ->toThrow(DomainException::class, 'Scarce Widget');
});

test('deducting stock twice only takes it once', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $order = orderWithLines([[$product, 3]]);

    $order->deductStock();
    $order->deductStock();

    expect($product->fresh()->stock)->toBe(7);
});

test('restoring stock twice only gives it back once', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $order = orderWithLines([[$product, 3]]);

    $order->deductStock();
    $order->restoreStock();
    $order->restoreStock();

    expect($product->fresh()->stock)->toBe(10)
        ->and($order->fresh()->stock_deducted_at)->toBeNull();
});

test('restoring stock on an order that never deducted is a no-op', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $order = orderWithLines([[$product, 3]]);

    $order->restoreStock();

    expect($product->fresh()->stock)->toBe(10);
});

test('a legacy pending order with stock already taken restores it on cancel', function () {
    $product = Product::factory()->create(['stock' => 7]);
    $order = orderWithLines([[$product, 3]], stockDeducted: true);

    $order->moveTo(OrderStatus::Cancelled);

    expect($product->fresh()->stock)->toBe(10)
        ->and($order->fresh()->stock_deducted_at)->toBeNull();
});

test('a legacy pending order with stock already taken is not deducted again when paid', function () {
    $product = Product::factory()->create(['stock' => 7]);
    $order = orderWithLines([[$product, 3]], stockDeducted: true);

    $order->moveTo(OrderStatus::Paid);

    expect($product->fresh()->stock)->toBe(7);
});

test('every item is rolled back together when the second is short', function () {
    $plenty = Product::factory()->create(['stock' => 10]);
    $short = Product::factory()->create(['stock' => 1]);
    $order = orderWithLines([[$plenty, 2], [$short, 5]]);

    expect(fn () => $order->moveTo(OrderStatus::Paid))->toThrow(InsufficientStockException::class);

    expect($plenty->fresh()->stock)->toBe(10)
        ->and($short->fresh()->stock)->toBe(1)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($order->fresh()->stock_deducted_at)->toBeNull()
        ->and($order->statusHistories()->count())->toBe(0);
});
