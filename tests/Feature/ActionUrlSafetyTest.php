<?php

use App\Livewire\Admin\Info;
use App\Models\Information;
use App\Models\User;
use Livewire\Livewire;

test('tautan aksi berbahaya ditolak saat disimpan dan tidak tampil di halaman publik', function () {
    $this->actingAs(User::factory()->create(['role' => 'super_admin', 'is_active' => true]));

    Livewire::test(Info::class)
        ->set('title', 'Lowongan')
        ->set('action_url', 'javascript:alert(1)')
        ->call('save');

    expect(Information::first()->action_url)->toBe('');

    // Baris lama yang sudah keracunan tetap tidak boleh membawa skema JS ke halaman publik.
    Information::query()->update(['action_url' => 'javascript:alert(1)']);

    $this->get('/informasi')
        ->assertOk()
        ->assertDontSee('javascript:alert(1)');
});
