<?php

use App\Enums\OrderStatus;
use App\Filament\Pages\Checkout;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create());
});

test('the admin checkout page renders', function () {
    Livewire::test(Checkout::class)->assertOk();
});

test('an admin can place an order for a customer', function () {
    $customer = User::factory()->create();
    $first = Product::factory()->create(['price' => '100.00', 'stock' => 10]);
    $second = Product::factory()->create(['price' => '50.00', 'stock' => 10]);
    $coupon = Coupon::factory()->create(['discount' => '20.00']);

    Livewire::test(Checkout::class)
        ->fillForm([
            'customer_id' => $customer->id,
            'shipping_name' => 'Juan Dela Cruz',
            'shipping_address' => '123 Rizal Street',
            'items' => [
                ['product_id' => $first->id, 'quantity' => 2],
                ['product_id' => $second->id, 'quantity' => 1],
            ],
            'coupon_code' => $coupon->code,
        ])
        ->call('placeOrder')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $order = Order::with('items')->firstOrFail();

    expect($order->user->is($customer))->toBeTrue()
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->items)->toHaveCount(2)
        ->and($order->subtotal)->toBe('250.00')
        ->and($order->discount)->toBe('20.00')
        ->and($order->total)->toBe('230.00')
        ->and($first->fresh()->stock)->toBe(10);
});

test('the required fields are validated', function () {
    Livewire::test(Checkout::class)
        ->fillForm(['customer_id' => null, 'shipping_name' => null, 'shipping_address' => null])
        ->call('placeOrder')
        ->assertHasFormErrors([
            'customer_id' => 'required',
            'shipping_name' => 'required',
            'shipping_address' => 'required',
        ]);

    expect(Order::count())->toBe(0);
});

test('a quantity above the stock is rejected', function () {
    $product = Product::factory()->create(['stock' => 2]);

    Livewire::test(Checkout::class)
        ->fillForm([
            'customer_id' => User::factory()->create()->id,
            'shipping_name' => 'Juan Dela Cruz',
            'shipping_address' => '123 Rizal Street',
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
        ])
        ->call('placeOrder')
        ->assertHasFormErrors();

    expect(Order::count())->toBe(0)
        ->and($product->fresh()->stock)->toBe(2);
});

test('an invalid coupon code is rejected', function () {
    $product = Product::factory()->create(['stock' => 5]);

    Livewire::test(Checkout::class)
        ->fillForm([
            'customer_id' => User::factory()->create()->id,
            'shipping_name' => 'Juan Dela Cruz',
            'shipping_address' => '123 Rizal Street',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'coupon_code' => 'NOPE',
        ])
        ->call('placeOrder')
        ->assertHasFormErrors(['coupon_code']);

    expect(Order::count())->toBe(0);
});
