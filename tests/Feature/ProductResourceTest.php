<?php

use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\RelationManagers\ProductsRelationManager;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(superAdmin());
    Storage::fake('public');
});

test('a product can be created from the admin panel', function () {
    $category = Category::factory()->create();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'category_id' => $category->id,
            'name' => 'Admin Widget',
            'price' => 19.99,
            'stock' => 7,
            'description' => 'Made in admin',
            'images' => [UploadedFile::fake()->image('widget.jpg')],
            'is_available' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::where('name', 'Admin Widget')->firstOrFail();

    expect($product->category_id)->toBe($category->id)
        ->and($product->stock)->toBe(7)
        ->and($product->getMedia('products'))->toHaveCount(1);
});

test('a product can be updated from the admin panel', function () {
    $product = Product::factory()->create(['name' => 'Old', 'stock' => 1]);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['name' => 'New', 'stock' => 20, 'is_available' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($product->refresh())
        ->name->toBe('New')
        ->stock->toBe(20)
        ->is_available->toBeFalse();
});

test('invalid product data is rejected', function () {
    Livewire::test(CreateProduct::class)
        ->fillForm(['category_id' => null, 'name' => null, 'price' => -1, 'stock' => -1])
        ->call('create')
        ->assertHasFormErrors([
            'category_id' => 'required',
            'name' => 'required',
            'price' => 'min',
            'stock' => 'min',
        ]);
});

test('the category is preselected when managing products from a category', function () {
    $category = Category::factory()->create();
    $other = Category::factory()->create();
    $product = Product::factory()->for($category)->create();

    Livewire::test(ProductsRelationManager::class, [
        'ownerRecord' => $category,
        'pageClass' => EditCategory::class,
    ])
        ->callAction(TestAction::make('create')->table(), [
            'name' => 'From Category',
            'price' => 5,
            'stock' => 2,
        ])
        ->assertHasNoFormErrors();

    expect(Product::where('name', 'From Category')->firstOrFail()->category_id)->toBe($category->id);

    Livewire::test(ProductsRelationManager::class, [
        'ownerRecord' => $category,
        'pageClass' => EditCategory::class,
    ])
        ->callAction(TestAction::make('edit')->table($product), ['name' => 'Renamed'])
        ->assertHasNoFormErrors();

    expect($product->refresh())->name->toBe('Renamed')->category_id->toBe($category->id)
        ->and($other->products()->count())->toBe(0);
});

test('the create product page preselects the category given in the url', function () {
    Category::factory()->create();
    $category = Category::factory()->create();

    Livewire::withQueryParams(['category_id' => $category->id])
        ->test(CreateProduct::class)
        ->assertSchemaStateSet(['category_id' => $category->id]);
});

test('the new product button on a category links to the create page with that category', function () {
    $category = Category::factory()->create();

    Livewire::test(ProductsRelationManager::class, [
        'ownerRecord' => $category,
        'pageClass' => EditCategory::class,
    ])->assertActionHasUrl(
        TestAction::make('create')->table(),
        ProductResource::getUrl('create', ['category_id' => $category->id]),
    );
});

test('product images must be jpeg or png and under 5mb', function () {
    $category = Category::factory()->create();

    $attributes = fn (array $images): array => [
        'category_id' => $category->id,
        'name' => 'Image Rules',
        'price' => 5,
        'stock' => 1,
        'images' => $images,
    ];

    Livewire::test(CreateProduct::class)
        ->fillForm($attributes([UploadedFile::fake()->image('anim.gif')]))
        ->call('create')
        ->assertHasFormErrors(['images']);

    Livewire::test(CreateProduct::class)
        ->fillForm($attributes([UploadedFile::fake()->image('big.jpg')->size(5121)]))
        ->call('create')
        ->assertHasFormErrors(['images']);

    Livewire::test(CreateProduct::class)
        ->fillForm($attributes([UploadedFile::fake()->image('ok.png')->size(5000)]))
        ->call('create')
        ->assertHasNoFormErrors();
});
