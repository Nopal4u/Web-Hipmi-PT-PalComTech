<?php

use App\Models\User;

test('akun yang belum ganti password hanya bisa membuka halaman ganti sandi', function () {
    $user = User::factory()->create([
        'role' => 'super_admin',
        'is_active' => true,
        'must_change_password' => true,
    ]);

    $this->actingAs($user)
        ->get(route('admin.overview'))
        ->assertRedirect(route('admin.password'));

    $this->get(route('admin.password'))->assertOk();

    $user->update(['must_change_password' => false]);

    $this->get(route('admin.overview'))->assertOk();
});
