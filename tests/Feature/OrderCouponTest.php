<?php

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;

/**
 * Build an order whose single line totals the given amount.
 */
function orderWorth(string $amount, OrderStatus $status = OrderStatus::Pending): Order
{
    $order = Order::factory()->create(['status' => $status]);
    OrderItem::factory()->for($order)->create(['unit_price' => $amount, 'quantity' => 1, 'line_total' => $amount]);
    $order->recalculateTotals();

    return $order->fresh();
}

test('applying a coupon recalculates the discount and total', function () {
    $order = orderWorth('100.00');
    $coupon = Coupon::factory()->create(['discount' => '30.00']);

    $order->applyCoupon($coupon);

    $order->refresh();

    expect($order->coupon_id)->toBe($coupon->id)
        ->and($order->subtotal)->toBe('100.00')
        ->and($order->discount)->toBe('30.00')
        ->and($order->total)->toBe('70.00');
});

test('a discount larger than the subtotal is capped', function () {
    $order = orderWorth('10.00');
    $coupon = Coupon::factory()->create(['discount' => '50.00']);

    $order->applyCoupon($coupon);

    expect($order->fresh()->discount)->toBe('10.00')
        ->and($order->fresh()->total)->toBe('0.00');
});

test('an expired or inactive coupon is refused', function (string $state) {
    $order = orderWorth('100.00');
    $coupon = match ($state) {
        'inactive' => Coupon::factory()->inactive()->create(),
        'expired' => Coupon::factory()->expired()->create(),
    };

    expect(fn () => $order->applyCoupon($coupon))->toThrow(DomainException::class);

    expect($order->fresh()->coupon_id)->toBeNull()
        ->and($order->fresh()->total)->toBe('100.00');
})->with(['inactive', 'expired']);

test('a coupon cannot be applied to a non-pending order', function (OrderStatus $status) {
    $order = orderWorth('100.00', $status);
    $coupon = Coupon::factory()->create(['discount' => '30.00']);

    expect(fn () => $order->applyCoupon($coupon))->toThrow(DomainException::class);

    expect($order->fresh()->coupon_id)->toBeNull()
        ->and($order->fresh()->total)->toBe('100.00');
})->with([OrderStatus::Paid, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Cancelled]);

test('removing a coupon resets the totals', function () {
    $order = orderWorth('100.00');
    $order->applyCoupon(Coupon::factory()->create(['discount' => '30.00']));

    $order->removeCoupon();

    $order->refresh();

    expect($order->coupon_id)->toBeNull()
        ->and($order->discount)->toBe('0.00')
        ->and($order->total)->toBe('100.00');
});

test('a coupon cannot be removed from a non-pending order', function () {
    $coupon = Coupon::factory()->create(['discount' => '30.00']);
    $order = orderWorth('100.00');
    $order->applyCoupon($coupon);
    $order->update(['status' => OrderStatus::Paid]);

    expect(fn () => $order->removeCoupon())->toThrow(DomainException::class);

    expect($order->fresh()->coupon_id)->toBe($coupon->id)
        ->and($order->fresh()->total)->toBe('70.00');
});
