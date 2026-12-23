<?php

use App\Livewire\Admin\Info;
use App\Models\Information;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

test('form informasi dikembalikan ke kondisi awal setelah import', function () {
    $user = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
    $info = Information::create(['title' => 'Lama', 'category' => 'Pengumuman']);

    $backup = UploadedFile::fake()->createWithContent('informasi.json', json_encode([
        ['title' => 'Informasi Hasil Impor', 'category' => 'Pengumuman', 'status' => 'buka'],
    ], JSON_THROW_ON_ERROR));

    Livewire::actingAs($user)->test(Info::class)
        ->set('editingId', $info->id)
        ->set('panelOpen', true)
        ->set('title', 'Form Basi')
        ->set('status', 'tutup')
        ->set('action_label', 'Label Basi')
        ->set('importFile', $backup)
        ->assertHasNoErrors()
        ->assertSet('editingId', null)
        ->assertSet('panelOpen', false)
        ->assertSet('title', '')
        ->assertSet('category', 'Open Recruitment')
        ->assertSet('status', 'buka')
        ->assertSet('action_label', 'Daftar Sekarang');

    expect(Information::where('title', 'Informasi Hasil Impor')->exists())->toBeTrue();
});

function infoPanelAdmin(): User
{
    return User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
}

test('tombol tambah membuka drawer dengan formulir kosong dan bisa ditutup', function () {
    $component = Livewire::actingAs(infoPanelAdmin())->test(Info::class);

    $component->set('title', 'Sisa isian')
        ->call('openPanel')
        ->assertSet('panelOpen', true)
        ->assertSet('editingId', null)
        ->assertSet('title', '')
        ->assertSeeHtml('class="mf open"');

    $component->call('closePanel')
        ->assertSet('panelOpen', false)
        ->assertSet('title', '')
        ->assertDontSeeHtml('class="mf open"');
});

test('tombol edit membuka drawer dengan data informasi terpilih', function () {
    $info = Information::create([
        'title'    => 'Open Recruitment Batch II',
        'category' => 'Pengumuman',
        'status'   => 'buka',
    ]);

    Livewire::actingAs(infoPanelAdmin())->test(Info::class)
        ->call('edit', $info->id)
        ->assertSet('panelOpen', true)
        ->assertSet('editingId', $info->id)
        ->assertSet('title', 'Open Recruitment Batch II')
        ->assertSeeHtml('class="mf open"');
});

test('menyimpan informasi menutup drawer setelah berhasil', function () {
    Livewire::actingAs(infoPanelAdmin())->test(Info::class)
        ->call('openPanel')
        ->assertSet('panelOpen', true)
        ->set('title', 'Informasi Baru')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('panelOpen', false)
        ->assertSet('title', '');

    expect(Information::where('title', 'Informasi Baru')->exists())->toBeTrue();
});
