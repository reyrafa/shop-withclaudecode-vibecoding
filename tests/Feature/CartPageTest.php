<?php

use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('the cart page is only for signed in users', function () {
    auth()->logout();

    $this->get(route('cart'))->assertRedirect(route('login'));
});

test('an empty cart shows the empty state', function () {
    $this->get(route('cart'))
        ->assertOk()
        ->assertSee('Your cart is empty');
});

test('adding to cart redirects to the cart page', function () {
    $product = Product::factory()->create(['stock' => 10]);

    Livewire::test('pages::product-show', ['product' => $product])
        ->set('quantity', 2)
        ->call('addToCart')
        ->assertRedirectToRoute('cart');
});

test('the cart lists items with line and order totals', function () {
    $first = Product::factory()->create(['price' => '249.00', 'stock' => 10]);
    $second = Product::factory()->create(['price' => '120.50', 'stock' => 10]);

    $this->withSession(['cart' => [$first->id => 2, $second->id => 1]]);

    Livewire::test('pages::cart')
        ->assertSee($first->name)
        ->assertSee($second->name)
        ->assertSee('618.50');
});

test('the quantity stays between one and the current stock', function () {
    $product = Product::factory()->create(['stock' => 3]);

    $this->withSession(['cart' => [$product->id => 2]]);

    Livewire::test('pages::cart')
        ->call('increment', $product->id)
        ->call('increment', $product->id);

    expect(session('cart'))->toBe([$product->id => 3]);

    Livewire::test('pages::cart')->call('setQuantity', $product->id, 0);

    expect(session('cart'))->toBe([$product->id => 1]);
});

test('an item can be removed from the cart', function () {
    $product = Product::factory()->create(['stock' => 5]);

    $this->withSession(['cart' => [$product->id => 1]]);

    Livewire::test('pages::cart')
        ->call('remove', $product->id)
        ->assertSee('Your cart is empty');

    expect(session('cart'))->toBe([]);
});

test('products that are no longer purchasable are dropped from the cart', function () {
    $soldOut = Product::factory()->outOfStock()->create();
    $available = Product::factory()->create(['stock' => 5]);

    $this->withSession(['cart' => [$soldOut->id => 1, $available->id => 9]]);

    Livewire::test('pages::cart')
        ->assertDontSee($soldOut->name)
        ->assertSee($available->name);

    expect(session('cart'))->toBe([$available->id => 5]);
});
