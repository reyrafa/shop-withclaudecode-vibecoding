<?php

use App\Models\Product;

test('landing page shows SEO tags and auth links for guests', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<meta name="description"', false)
        ->assertSee('<link rel="canonical" href="'.route('home').'"', false)
        ->assertSee('property="og:image"', false)
        ->assertSee('name="twitter:card"', false)
        ->assertSee('application/ld+json', false)
        ->assertSee(route('login'), false)
        ->assertSee(route('register'), false);
});

test('landing page shows only the five latest products', function () {
    Product::factory()->create(['name' => 'Oldest Widget', 'created_at' => now()->subDays(10)]);
    $latest = Product::factory()->count(5)->create(['created_at' => now()]);

    $response = $this->get(route('home'))->assertOk();

    $response->assertDontSee('Oldest Widget');
    $latest->each(fn (Product $product) => $response->assertSee($product->name));
});
