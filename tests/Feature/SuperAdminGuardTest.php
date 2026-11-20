<?php

use App\Livewire\Admin\Accounts;
use App\Models\User;
use Livewire\Livewire;

function superAdmin(array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ], $overrides));
}

test('super admin aktif masih bisa dihapus jika tersisa dua akun aktif', function () {
    $actor = superAdmin();
    $target = superAdmin();

    Livewire::actingAs($actor)->test(Accounts::class)
        ->call('delete', $target->id);

    expect(User::find($target->id))->toBeNull();
});

test('akun super admin tidak bisa dihapus jika hanya tersisa satu yang aktif', function () {
    $actor = superAdmin();
    $target = superAdmin(['is_active' => false]);
    superAdmin(['is_active' => false]);

    Livewire::actingAs($actor)->test(Accounts::class)
        ->call('delete', $target->id);

    expect(User::find($target->id))->not->toBeNull();
});
