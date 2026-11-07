<?php

use App\Enums\ProductAvailability;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function productsComponent()
{
    return Livewire::test('pages::products');
}

test('guests are redirected to the login page', function () {
    auth()->logout();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('the product management page is shown on the dashboard', function () {
    Product::factory()->create(['name' => 'Dash Item']);

    $this->get(route('dashboard'))->assertOk()->assertSee('Dash Item')->assertSee('Add product');
});

test('it lists products with category and availability badge', function () {
    $category = Category::factory()->create(['name' => 'Gadgets']);
    Product::factory()->for($category)->create(['name' => 'Widget', 'price' => 1234.5]);

    productsComponent()
        ->assertSee('Widget')
        ->assertSee('Gadgets')
        ->assertSee('1,234.50')
        ->assertSee('Available');
});

test('it greets the signed-in user under a Dashboard heading', function () {
    $user = User::factory()->create(['name' => 'Ada Lovelace']);
    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertSee('Dashboard')
        ->assertSee('Welcome back, Ada Lovelace');
});

test('it shows the stock quantity on each card', function () {
    Product::factory()->create(['stock' => 42]);

    productsComponent()->assertSee('Stock: 42');
});

test('the availability filter offers only available, low stock and out of stock', function () {
    expect(ProductAvailability::filterable())->toBe([
        ProductAvailability::Available,
        ProductAvailability::LowStock,
        ProductAvailability::OutOfStock,
    ]);

    productsComponent()
        ->assertSeeHtml('value="low_stock"')
        ->assertDontSeeHtml('value="unavailable"');
});

test('it does not show summary stats', function () {
    Product::factory()->count(3)->create();

    productsComponent()->assertDontSeeHtml('data-test="product-stats"');
});

test('it shows a chart placeholder and a peso price when a product has no image', function () {
    Product::factory()->create(['image' => null, 'price' => 1250]);

    productsComponent()
        ->assertSeeHtml('data-test="image-placeholder"')
        ->assertSee('₱1,250.00');
});

test('availability derives from the toggle and stock', function () {
    expect(Product::factory()->make(['stock' => 6])->availability)->toBe(ProductAvailability::Available)
        ->and(Product::factory()->make(['stock' => Product::LOW_STOCK_THRESHOLD])->availability)->toBe(ProductAvailability::LowStock)
        ->and(Product::factory()->make(['stock' => 0])->availability)->toBe(ProductAvailability::OutOfStock)
        ->and(Product::factory()->unavailable()->make(['stock' => 50])->availability)->toBe(ProductAvailability::Unavailable);
});

test('it searches products by name', function () {
    Product::factory()->create(['name' => 'Blue Mug']);
    Product::factory()->create(['name' => 'Red Chair']);

    productsComponent()
        ->set('search', 'mug')
        ->assertSee('Blue Mug')
        ->assertDontSee('Red Chair');
});

test('it filters by category', function () {
    $mugs = Category::factory()->create();
    Product::factory()->for($mugs)->create(['name' => 'Blue Mug']);
    Product::factory()->create(['name' => 'Red Chair']);

    productsComponent()
        ->set('category', (string) $mugs->id)
        ->assertSee('Blue Mug')
        ->assertDontSee('Red Chair');
});

test('it filters by availability', function (ProductAvailability $state, string $visible) {
    Product::factory()->create(['name' => 'Plenty Item', 'stock' => 50]);
    Product::factory()->lowStock()->create(['name' => 'Few Item']);
    Product::factory()->outOfStock()->create(['name' => 'Gone Item']);
    Product::factory()->unavailable()->create(['name' => 'Hidden Item', 'stock' => 50]);

    $component = productsComponent()->set('availability', $state->value)->assertSee($visible);

    foreach (['Plenty Item', 'Few Item', 'Gone Item', 'Hidden Item'] as $name) {
        if ($name !== $visible) {
            $component->assertDontSee($name);
        }
    }
})->with([
    'available' => [ProductAvailability::Available, 'Plenty Item'],
    'low stock' => [ProductAvailability::LowStock, 'Few Item'],
    'out of stock' => [ProductAvailability::OutOfStock, 'Gone Item'],
    'unavailable' => [ProductAvailability::Unavailable, 'Hidden Item'],
]);

test('it filters by price range', function () {
    Product::factory()->create(['name' => 'Cheap Item', 'price' => 5]);
    Product::factory()->create(['name' => 'Mid Item', 'price' => 50]);
    Product::factory()->create(['name' => 'Pricey Item', 'price' => 500]);

    productsComponent()
        ->set('minPrice', '10')
        ->set('maxPrice', '100')
        ->assertSee('Mid Item')
        ->assertDontSee('Cheap Item')
        ->assertDontSee('Pricey Item');
});

test('it sorts products', function (string $sort, array $expected) {
    Product::factory()->create(['name' => 'Bravo', 'price' => 20, 'stock' => 30]);
    Product::factory()->create(['name' => 'Alpha', 'price' => 30, 'stock' => 10]);
    Product::factory()->create(['name' => 'Charlie', 'price' => 10, 'stock' => 20]);

    $names = productsComponent()->set('sort', $sort)->instance()->products->pluck('name')->all();

    expect($names)->toBe($expected);
})->with([
    'newest' => ['newest', ['Charlie', 'Alpha', 'Bravo']],
    'oldest' => ['oldest', ['Bravo', 'Alpha', 'Charlie']],
    'name asc' => ['name_asc', ['Alpha', 'Bravo', 'Charlie']],
    'name desc' => ['name_desc', ['Charlie', 'Bravo', 'Alpha']],
    'price asc' => ['price_asc', ['Charlie', 'Bravo', 'Alpha']],
    'price desc' => ['price_desc', ['Alpha', 'Bravo', 'Charlie']],
    'stock asc' => ['stock_asc', ['Alpha', 'Charlie', 'Bravo']],
]);

test('it paginates 12 per page and resets to page 1 when filters change', function () {
    Product::factory()->count(30)->create();

    $component = productsComponent();
    expect($component->instance()->products)->toHaveCount(12);

    $component->call('gotoPage', 2)->assertSet('paginators.page', 2)
        ->set('search', 'zzz')
        ->assertSet('paginators.page', 1);
});

test('it shows an empty state and clears filters', function () {
    Product::factory()->create(['name' => 'Blue Mug']);

    productsComponent()
        ->set('search', 'nothing-matches')
        ->assertSee('No products match your filters')
        ->assertSee('Try adjusting your search, price range or category.')
        ->assertSeeHtml('data-test="clear-filters-button"')
        ->call('clearFilters')
        ->assertSet('search', '')
        ->assertSee('Blue Mug');
});

test('it creates a product with an image', function () {
    Storage::fake('public');
    $category = Category::factory()->create();

    productsComponent()
        ->call('create')
        ->set('name', 'New Lamp')
        ->set('categoryId', (string) $category->id)
        ->set('price', '19.99')
        ->set('stock', '7')
        ->set('description', 'Bright.')
        ->set('image', UploadedFile::fake()->image('lamp.jpg'))
        ->set('isAvailable', true)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('New Lamp');

    $product = Product::firstWhere('name', 'New Lamp');
    expect($product->category_id)->toBe($category->id)
        ->and($product->price)->toBe('19.99')
        ->and($product->stock)->toBe(7)
        ->and($product->is_available)->toBeTrue();
    Storage::disk('public')->assertExists($product->image);
});

test('it validates the product form', function (array $input, array $errors) {
    productsComponent()
        ->set('name', $input['name'] ?? '')
        ->set('categoryId', $input['categoryId'] ?? '')
        ->set('price', $input['price'] ?? '')
        ->set('stock', $input['stock'] ?? '')
        ->set('image', $input['image'] ?? null)
        ->call('save')
        ->assertHasErrors($errors);

    expect(Product::count())->toBe(0);
})->with([
    'empty form' => [[], ['name' => 'required', 'categoryId' => 'required', 'price' => 'required', 'stock' => 'required']],
    'negative price' => [['name' => 'x', 'categoryId' => '1', 'price' => '-1', 'stock' => '1'], ['price' => 'min']],
    'non numeric stock' => [['name' => 'x', 'categoryId' => '1', 'price' => '1', 'stock' => 'abc'], ['stock' => 'integer']],
    'unknown category' => [['name' => 'x', 'categoryId' => '999', 'price' => '1', 'stock' => '1'], ['categoryId' => 'exists']],
    'image too large' => [['name' => 'x', 'price' => '1', 'stock' => '1', 'image' => UploadedFile::fake()->image('big.jpg')->size(3000)], ['image' => 'max']],
    'not an image' => [['name' => 'x', 'price' => '1', 'stock' => '1', 'image' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], ['image' => 'image']],
]);
