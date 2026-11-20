<?php

use App\Livewire\Admin\Info;
use App\Livewire\Admin\Programs;
use App\Models\Division;
use App\Models\User;
use Livewire\Livewire;

test('panjang action_url dan banner informasi sesuai lebar kolom database', function () {
    $user = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);

    Livewire::actingAs($user)->test(Info::class)
        ->set('title', 'Informasi')
        ->set('category', 'Pengumuman')
        ->set('status', 'buka')
        ->set('action_url', str_repeat('a', 256))
        ->set('banner', str_repeat('b', 256))
        ->call('save')
        ->assertHasErrors(['action_url', 'banner']);
});

test('panjang jadwal program sesuai lebar kolom database', function () {
    $user = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
    $division = Division::create([
        'numeral' => 'I', 'name' => 'Divisi', 'short_name' => 'Divisi',
    ]);

    Livewire::actingAs($user)->test(Programs::class)
        ->set('division_id', $division->id)
        ->set('title', 'Program')
        ->set('status', 'mendatang')
        ->set('schedule', str_repeat('x', 41))
        ->call('save')
        ->assertHasErrors('schedule');
});
