<?php

use App\Livewire\Admin\Accounts;
use App\Livewire\Admin\Audit;
use App\Livewire\Admin\Settings;
use App\Models\User;
use Livewire\Livewire;

function moduleUser(): User
{
    return User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);
}

test('komponen akun menolak interaksi setelah akses dicabut', function () {
    $user = moduleUser();
    $component = Livewire::actingAs($user)->test(Accounts::class);

    $user->update(['role' => 'admin_media']);

    $component->call('resetForm')->assertStatus(403);
});

test('komponen audit menolak render ulang setelah akses dicabut', function () {
    $user = moduleUser();
    $component = Livewire::actingAs($user)->test(Audit::class);

    $user->update(['role' => 'admin_media']);

    $component->call('$refresh')->assertStatus(403);
});

test('komponen pengaturan menolak aksi setelah akses dicabut', function () {
    $user = moduleUser();
    $component = Livewire::actingAs($user)->test(Settings::class);

    $user->update(['role' => 'admin_media']);

    $component->call('reloadData')->assertStatus(403);
});
