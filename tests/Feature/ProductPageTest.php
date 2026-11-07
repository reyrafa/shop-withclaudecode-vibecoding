<?php

use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('available and low stock products can be opened', function () {
    $this->get(route('products.show', Product::factory()->create()))->assertOk();
    $this->get(route('products.show', Product::factory()->lowStock()->create()))->assertOk();
});

test('out of stock and unavailable products cannot be opened', function () {
    $this->get(route('products.show', Product::factory()->outOfStock()->create()))->assertNotFound();
    $this->get(route('products.show', Product::factory()->unavailable()->create()))->assertNotFound();
});

test('dashboard cards only link to purchasable products', function () {
    $buyable = Product::factory()->create();
    $soldOut = Product::factory()->outOfStock()->create();

    $this->get(route('dashboard'))
        ->assertSee(route('products.show', $buyable), false)
        ->assertDontSee(route('products.show', $soldOut), false);
});

test('adding to cart stores the quantity in the session', function () {
    $product = Product::factory()->create(['stock' => 10]);

    Livewire::test('pages::product-show', ['product' => $product])
        ->set('quantity', 3)
        ->call('addToCart')
        ->assertHasNoErrors();

    expect(session('cart'))->toBe([$product->id => 3]);
});

test('quantity must be between one and the current stock', function (int $quantity) {
    $product = Product::factory()->create(['stock' => 10]);

    Livewire::test('pages::product-show', ['product' => $product])
        ->set('quantity', $quantity)
        ->call('addToCart')
        ->assertHasErrors('quantity');

    expect(session('cart'))->toBeNull();
})->with([0, 11]);

test('stepper stays within one and the stock', function () {
    $product = Product::factory()->create(['stock' => 2]);

    Livewire::test('pages::product-show', ['product' => $product])
        ->call('decrement')->assertSet('quantity', 1)
        ->call('increment')->call('increment')->assertSet('quantity', 2);
});
