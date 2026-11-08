<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;

beforeEach(function () {
    $this->customer = User::factory()->create();
    $this->actingAs($this->customer);

    $this->order = Order::factory()->for($this->customer)->create([
        'order_number' => 'ORD-1042',
        'subtotal' => '1517.50',
        'discount' => '0.00',
        'total' => '1517.50',
        'shipping_name' => 'Juan Dela Cruz',
        'shipping_address' => '123 Rizal Street',
    ]);

    OrderItem::factory()->for($this->order)->create([
        'product_name' => 'Walnut Desk',
        'unit_price' => '1517.50',
        'quantity' => 1,
        'line_total' => '1517.50',
    ]);
});

test('the owner sees the confirmation with order details', function () {
    $this->get(route('orders.show', $this->order))
        ->assertOk()
        ->assertSee('Thank you, your order is confirmed')
        ->assertSee('ORD-1042')
        ->assertSee('Pending')
        ->assertSee('Walnut Desk')
        ->assertSee('1 × ₱1,517.50', false)
        ->assertSee('₱1,517.50', false)
        ->assertSee('Juan Dela Cruz')
        ->assertSee('123 Rizal Street')
        ->assertDontSee('Discount');
});

test('a discount row is shown only when the order has a discount', function () {
    $this->order->update(['discount' => '100.00', 'total' => '1417.50']);

    $this->get(route('orders.show', $this->order))
        ->assertOk()
        ->assertSee('Discount')
        ->assertSee('-₱100.00', false)
        ->assertSee('₱1,417.50', false);
});

test('the confirmation redirects back to the dashboard', function () {
    $this->get(route('orders.show', $this->order))
        ->assertSee('data-test="redirect-card"', false)
        ->assertSee('Redirect countdown')
        ->assertSee('Go to Dashboard now')
        ->assertSee(route('dashboard'), false);
});

test('another customers order is forbidden', function () {
    $other = Order::factory()->create();

    $this->get(route('orders.show', $other))->assertForbidden();
});

test('guests are sent to login', function () {
    auth()->logout();

    $this->get(route('orders.show', $this->order))->assertRedirect(route('login'));
});
