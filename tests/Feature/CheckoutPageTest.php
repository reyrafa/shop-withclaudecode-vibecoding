<?php

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->customer = User::factory()->create();
    $this->actingAs($this->customer);
});

test('the checkout page is only for signed in users', function () {
    auth()->logout();

    $this->get(route('checkout'))->assertRedirect(route('login'));
});

test('an empty cart is sent back to the cart page', function () {
    Livewire::test('pages::checkout')->assertRedirectToRoute('cart');
});

test('the cart links to checkout', function () {
    $product = Product::factory()->create(['stock' => 5]);
    $this->withSession(['cart' => [$product->id => 1]]);

    $this->get(route('cart'))->assertSee(route('checkout'), false);
});

test('placing an order creates it, clears the cart and shows the confirmation', function () {
    $product = Product::factory()->create(['price' => '100.00', 'stock' => 5]);
    $this->withSession(['cart' => [$product->id => 2]]);

    Livewire::test('pages::checkout')
        ->set('shippingName', 'Juan Dela Cruz')
        ->set('shippingAddress', '123 Rizal Street')
        ->call('placeOrder')
        ->assertHasNoErrors()
        ->assertRedirectToRoute('orders.show', Order::query()->first() ?? 1);

    $order = Order::with('items')->firstOrFail();

    expect($order->user->is($this->customer))->toBeTrue()
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->total)->toBe('200.00')
        ->and($product->fresh()->stock)->toBe(5)
        ->and(session('cart'))->toBeNull();
});

test('the shipping details are required', function () {
    $product = Product::factory()->create(['stock' => 5]);
    $this->withSession(['cart' => [$product->id => 1]]);

    Livewire::test('pages::checkout')
        ->set('shippingName', '')
        ->set('shippingAddress', '')
        ->call('placeOrder')
        ->assertHasErrors(['shippingName', 'shippingAddress']);

    expect(Order::count())->toBe(0);
});

test('a valid coupon is shown in the summary and discounts the order', function () {
    $product = Product::factory()->create(['price' => '100.00', 'stock' => 5]);
    $coupon = Coupon::factory()->create(['discount' => '25.00']);
    $this->withSession(['cart' => [$product->id => 1]]);

    Livewire::test('pages::checkout')
        ->set('couponCode', $coupon->code)
        ->call('applyCoupon')
        ->assertSee('75.00')
        ->set('shippingAddress', '123 Rizal Street')
        ->call('placeOrder');

    expect(Order::firstOrFail()->total)->toBe('75.00');
});

test('an expired coupon is rejected', function () {
    $product = Product::factory()->create(['stock' => 5]);
    $coupon = Coupon::factory()->expired()->create();
    $this->withSession(['cart' => [$product->id => 1]]);

    Livewire::test('pages::checkout')
        ->set('couponCode', $coupon->code)
        ->call('applyCoupon')
        ->assertHasErrors('couponCode');
});

test('a product that sold out since the cart was built blocks the order', function () {
    $product = Product::factory()->create(['stock' => 5]);
    $this->withSession(['cart' => [$product->id => 4]]);

    $component = Livewire::test('pages::checkout')->set('shippingAddress', '123 Rizal Street');

    $product->update(['stock' => 0]);

    $component->call('placeOrder')->assertHasErrors('items');

    expect(Order::count())->toBe(0)
        ->and($product->fresh()->stock)->toBe(0);
});

test('the quantity is clamped to the remaining stock so it can never oversell', function () {
    $product = Product::factory()->create(['stock' => 5]);
    $this->withSession(['cart' => [$product->id => 4]]);

    $component = Livewire::test('pages::checkout')->set('shippingAddress', '123 Rizal Street');

    $product->update(['stock' => 2]);

    $component->call('placeOrder');

    expect(Order::firstOrFail()->items->first()->quantity)->toBe(2)
        ->and($product->fresh()->stock)->toBe(2);
});

test('customers can see their own order confirmation', function () {
    $order = Order::factory()->for($this->customer)->create();

    $this->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee($order->order_number);
});

test('customers cannot see someone elses order', function () {
    $order = Order::factory()->create();

    $this->get(route('orders.show', $order))->assertForbidden();
});
