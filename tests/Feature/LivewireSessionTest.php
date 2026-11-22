<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('update livewire dari sesi lama ditolak setelah sandi diganti di perangkat lain', function () {
    $user = User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
        'password' => Hash::make('rahasia-lama'),
    ]);

    // Sesi A: halaman admin menyimpan hash sandi di session lewat auth.session.
    $html = $this->actingAs($user)->get(route('admin.overview'))->assertOk()->getContent();

    preg_match('/wire:snapshot="([^"]+)"/', $html, $matches);
    expect($matches[1] ?? null)->not->toBeNull();

    $snapshot = json_decode(
        html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    // Sesi B: sandi diganti, sehingga hash di sesi A menjadi basi.
    $user->update(['password' => Hash::make('rahasia-baru')]);

    $this->withHeader('X-Livewire', 'true')->postJson(route('default-livewire.update'), [
        'components' => [[
            'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
            'updates'  => [],
            'calls'    => [],
        ]],
    ])->assertUnauthorized();

    $this->assertGuest();
});
