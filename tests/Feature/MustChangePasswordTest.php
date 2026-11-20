<?php

use App\Livewire\Admin\ChangePassword;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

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

test('form ganti sandi tetap bisa disimpan lewat request Livewire', function () {
    $user = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => true,
        'password'             => Hash::make('sandilama123'),
    ]);

    $this->actingAs($user);

    $component = Livewire::test(ChangePassword::class)
        ->set('current_password', 'sandilama123')
        ->set('password', 'sandibaru123')
        ->set('password_confirmation', 'sandibaru123');

    expect($component->snapshot['memo']['name'])->toBe('admin.change-password');

    $response = $this->postJson(route('default-livewire.update'), [
        'components' => [[
            'snapshot' => json_encode($component->snapshot),
            'updates'  => [],
            'calls'    => [[
                'method' => 'save',
                'params' => [],
                'path'   => '',
            ]],
        ]],
    ], ['X-Livewire' => true]);

    $response->assertOk();
    expect($user->fresh()->must_change_password)->toBeFalse();

    $this->get(route('admin.overview'))->assertOk();
});
