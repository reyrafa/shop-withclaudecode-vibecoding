<?php

use App\Actions\PlaceOrder;
use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Validation\ValidationException;

function placeOrderFor(User $customer, array $lines, ?string $couponCode = null): Order
{
    return app(PlaceOrder::class)->handle($customer, $lines, 'Juan Dela Cruz', '123 Rizal Street', $couponCode);
}

test('it places a pending order with item snapshots and totals', function () {
    $customer = User::factory()->create();
    $first = Product::factory()->create(['price' => '249.00', 'stock' => 10]);
    $second = Product::factory()->create(['price' => '120.50', 'stock' => 10]);

    $order = placeOrderFor($customer, [$first->id => 2, $second->id => 1]);

    expect($order->user->is($customer))->toBeTrue()
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->order_number)->toStartWith('ORD-')
        ->and($order->items)->toHaveCount(2)
        ->and($order->items->firstWhere('product_id', $first->id)->line_total)->toBe('498.00')
        ->and($order->subtotal)->toBe('618.50')
        ->and($order->discount)->toBe('0.00')
        ->and($order->total)->toBe('618.50');
});

test('it does not change the stock of the ordered products', function () {
    $product = Product::factory()->create(['stock' => 10]);

    $order = placeOrderFor(User::factory()->create(), [$product->id => 3]);

    expect($product->fresh()->stock)->toBe(10)
        ->and($order->fresh()->stock_deducted_at)->toBeNull();
});

test('it applies a coupon discount to the total', function () {
    $product = Product::factory()->create(['price' => '100.00', 'stock' => 10]);
    $coupon = Coupon::factory()->create(['discount' => '30.00']);

    $order = placeOrderFor(User::factory()->create(), [$product->id => 2], $coupon->code);

    expect($order->coupon->is($coupon))->toBeTrue()
        ->and($order->subtotal)->toBe('200.00')
        ->and($order->discount)->toBe('30.00')
        ->and($order->total)->toBe('170.00');
});

test('the discount never exceeds the subtotal', function () {
    $product = Product::factory()->create(['price' => '10.00', 'stock' => 10]);
    $coupon = Coupon::factory()->create(['discount' => '50.00']);

    $order = placeOrderFor(User::factory()->create(), [$product->id => 1], $coupon->code);

    expect($order->discount)->toBe('10.00')
        ->and($order->total)->toBe('0.00');
});

test('it rejects quantities above the available stock', function () {
    $product = Product::factory()->create(['stock' => 2]);

    expect(fn () => placeOrderFor(User::factory()->create(), [$product->id => 3]))
        ->toThrow(ValidationException::class);

    expect(Order::count())->toBe(0)
        ->and($product->fresh()->stock)->toBe(2);
});

test('it rejects unavailable products', function () {
    $product = Product::factory()->create(['stock' => 10, 'is_available' => false]);

    expect(fn () => placeOrderFor(User::factory()->create(), [$product->id => 1]))
        ->toThrow(ValidationException::class);
});

test('it rejects an empty order', function () {
    expect(fn () => placeOrderFor(User::factory()->create(), []))
        ->toThrow(ValidationException::class);
});

test('it rejects unknown, inactive and expired coupons without creating an order', function (string $state) {
    $product = Product::factory()->create(['stock' => 10]);
    $code = match ($state) {
        'unknown' => 'NOPE',
        'inactive' => Coupon::factory()->inactive()->create()->code,
        'expired' => Coupon::factory()->expired()->create()->code,
    };

    expect(fn () => placeOrderFor(User::factory()->create(), [$product->id => 1], $code))
        ->toThrow(ValidationException::class);

    expect(Order::count())->toBe(0)
        ->and($product->fresh()->stock)->toBe(10);
})->with(['unknown', 'inactive', 'expired']);
