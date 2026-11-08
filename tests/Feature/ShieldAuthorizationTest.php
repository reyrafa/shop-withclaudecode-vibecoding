<?php

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

it('forbids users without permissions from the product list', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ListProducts::class)->assertForbidden();
});

it('allows a super admin to see the product list', function () {
    $products = Product::factory()->count(2)->create();

    $this->actingAs(superAdmin());

    Livewire::test(ListProducts::class)
        ->assertOk()
        ->assertCanSeeTableRecords($products);
});

it('grants access through role permissions', function () {
    $role = Role::create(['name' => 'catalog_manager', 'guard_name' => 'web']);
    $role->givePermissionTo(Permission::findOrCreate('ViewAny:Product', 'web'));

    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user);

    Livewire::test(ListProducts::class)->assertOk();
});

it('lets a super admin manage roles', function () {
    $this->actingAs(superAdmin());

    $this->get('/admin/shield/roles')->assertOk();
});

it('keeps the roles resource away from users without permissions', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/admin/shield/roles')->assertForbidden();
});

it('keeps customers without roles out of the admin panel', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/admin')->assertForbidden();
});

it('lets users holding a role into the admin panel', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::create(['name' => 'catalog_manager', 'guard_name' => 'web']));

    $this->actingAs($user);

    $this->get('/admin')->assertOk();
});
