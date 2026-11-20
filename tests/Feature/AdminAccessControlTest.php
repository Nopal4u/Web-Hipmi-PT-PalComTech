<?php

use App\Livewire\Admin\Accounts;
use App\Models\User;
use Livewire\Livewire;

test('akun nonaktif dipaksa logout dan diarahkan ke halaman login', function () {
    $user = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => false,
        'must_change_password' => false,
    ]);

    $this->actingAs($user)
        ->get(route('admin.overview'))
        ->assertRedirect(route('admin.login'));

    $this->assertGuest();
});

test('aksi modul akun menolak user yang kehilangan akses saat sesi berjalan', function () {
    $user = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);

    $component = Livewire::actingAs($user)->test(Accounts::class);

    $user->update(['role' => 'admin_media']);

    $component->call('resetForm')->assertStatus(200);
    $component->call('save')->assertStatus(403);
});
