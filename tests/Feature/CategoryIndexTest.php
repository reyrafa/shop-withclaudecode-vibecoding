<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $this->get(route('categories.index'))
        ->assertRedirect(route('login'));
});

test('authenticated users see each category with its product count', function () {
    Category::factory()
        ->has(Product::factory()->count(3))
        ->create(['name' => 'Gadgets']);
    Category::factory()->create(['name' => 'Empty Shelf']);

    $this->actingAs(User::factory()->create())
        ->get(route('categories.index'))
        ->assertOk()
        ->assertSee('Gadgets')
        ->assertSee('3 products')
        ->assertSee('Empty Shelf')
        ->assertSee('0 products');
});
