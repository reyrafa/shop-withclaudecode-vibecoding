<?php

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->admin = superAdmin();
    $this->actingAs($this->admin);
});

it('lists users', function () {
    $users = User::factory()->count(3)->create();

    Livewire::test(ListUsers::class)->assertCanSeeTableRecords($users);
});

it('creates a user with the default password and assigned roles', function () {
    $role = Role::create(['name' => 'catalog_manager', 'guard_name' => 'web']);

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Jane', 'email' => 'jane@example.com', 'roles' => [$role->id]])
        ->call('create')
        ->assertHasNoFormErrors();

    $user = User::where('email', 'jane@example.com')->firstOrFail();

    expect(Hash::check(CreateUser::DEFAULT_PASSWORD, $user->password))->toBeTrue()
        ->and($user->hasRole('catalog_manager'))->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeTrue();
});

it('rejects a duplicate email', function () {
    $existing = User::factory()->create();

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Dup', 'email' => $existing->email])
        ->call('create')
        ->assertHasFormErrors(['email' => 'unique']);
});

it('edits a user and syncs roles', function () {
    $user = User::factory()->create();
    $role = Role::create(['name' => 'catalog_manager', 'guard_name' => 'web']);
    $oldPassword = $user->password;

    Livewire::test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm(['name' => 'Renamed', 'roles' => [$role->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    $user->refresh();

    expect($user->name)->toBe('Renamed')
        ->and($user->hasRole('catalog_manager'))->toBeTrue()
        ->and($user->password)->toBe($oldPassword);
});

it('deletes a user', function () {
    $user = User::factory()->create();

    Livewire::test(EditUser::class, ['record' => $user->getKey()])
        ->callAction(DeleteAction::class);

    expect(User::find($user->id))->toBeNull();
});

it('does not offer deleting yourself', function () {
    Livewire::test(EditUser::class, ['record' => $this->admin->getKey()])
        ->assertActionHidden(DeleteAction::class);
});

it('forbids users without permissions', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ListUsers::class)->assertForbidden();
});

it('only lets super admins impersonate customers', function () {
    $customer = User::factory()->create();
    $role = Role::create(['name' => 'catalog_manager', 'guard_name' => 'web']);
    $staff = User::factory()->create()->assignRole($role);

    expect($this->admin->canImpersonate())->toBeTrue()
        ->and($staff->canImpersonate())->toBeFalse()
        ->and($customer->canBeImpersonated())->toBeTrue()
        ->and($staff->canBeImpersonated())->toBeFalse();
});
