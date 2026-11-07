<?php

use App\Filament\Resources\Suppliers\Pages\CreateSupplier;
use App\Filament\Resources\Suppliers\Pages\ListSuppliers;
use App\Filament\Resources\Suppliers\Pages\ViewSupplier;
use App\Filament\Resources\Suppliers\RelationManagers\ProductsRelationManager;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Filament\Facades\Filament;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel('admin');
});

it('lists suppliers', function () {
    $suppliers = Supplier::factory()->count(3)->create();

    Livewire::test(ListSuppliers::class)
        ->assertCanSeeTableRecords($suppliers);
});

it('creates a supplier', function () {
    Livewire::test(CreateSupplier::class)
        ->fillForm(['name' => 'Acme Corp', 'email' => 'acme@example.com', 'phone' => '555-1234'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Supplier::where('email', 'acme@example.com')->exists())->toBeTrue();
});

it('shows a supplier products', function () {
    $supplier = Supplier::factory()->has(Product::factory()->count(2))->create();

    Livewire::test(ProductsRelationManager::class, ['ownerRecord' => $supplier, 'pageClass' => ViewSupplier::class])
        ->assertCanSeeTableRecords($supplier->products);
});
