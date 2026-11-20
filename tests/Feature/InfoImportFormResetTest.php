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
        ->set('title', 'Form Basi')
        ->set('status', 'tutup')
        ->set('action_label', 'Label Basi')
        ->set('importFile', $backup)
        ->assertHasNoErrors()
        ->assertSet('editingId', null)
        ->assertSet('title', '')
        ->assertSet('category', 'Open Recruitment')
        ->assertSet('status', 'buka')
        ->assertSet('action_label', 'Daftar Sekarang');

    expect(Information::where('title', 'Informasi Hasil Impor')->exists())->toBeTrue();
});
