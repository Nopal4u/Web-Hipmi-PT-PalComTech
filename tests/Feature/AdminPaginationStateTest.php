<?php

use App\Livewire\Admin\Businesses as AdminBusinesses;
use App\Livewire\Admin\Info as AdminInfo;
use App\Livewire\Admin\Registrations as AdminRegistrations;
use App\Livewire\Admin\Submissions as AdminSubmissions;
use App\Models\Business;
use App\Models\BusinessSubmission;
use App\Models\Information;
use App\Models\Registration;
use App\Models\User;
use Livewire\Livewire;

function adminPaginationUser(): User
{
    return User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
}

function adminPaginationSubmission(string $brand): BusinessSubmission
{
    return BusinessSubmission::create([
        'brand'         => $brand,
        'category'      => 'F&B',
        'description'   => 'Deskripsi',
        'founder'       => 'Pendiri',
        'study_program' => 'TI',
        'year'          => '2026',
        'nim'           => '123',
        'whatsapp'      => '08123456789',
        'status'        => 'menunggu',
        'photos'        => [],
    ]);
}

test('pencarian daftar usaha admin tetap tersimpan saat pindah halaman', function () {
    $admin = adminPaginationUser();

    for ($i = 1; $i <= 26; $i++) {
        Business::create([
            'name'       => 'Kopi '.$i,
            'category'   => 'F&B',
            'founder'    => 'Pendiri '.$i,
            'is_active'  => true,
            'sort_order' => $i,
        ]);
    }

    Livewire::actingAs($admin)->test(AdminBusinesses::class)
        ->set('search', 'Kopi')
        ->assertSee('Kopi 1')
        ->call('gotoPage', 2)
        ->assertSet('search', 'Kopi')
        ->assertSee('Kopi 1')
        ->assertDontSee('Kopi 26');
});

test('filter status informasi admin tetap tersimpan saat pindah halaman', function () {
    $admin = adminPaginationUser();

    for ($i = 1; $i <= 26; $i++) {
        Information::create([
            'title'    => 'Info Kopi '.$i,
            'category' => 'Pengumuman',
            'status'   => 'tutup',
        ]);
    }
    Information::create([
        'title'    => 'Info Lain',
        'category' => 'Pengumuman',
        'status'   => 'buka',
    ]);

    Livewire::actingAs($admin)->test(AdminInfo::class)
        ->set('statusFilter', 'tutup')
        ->assertSee('Info Kopi 1')
        ->call('gotoPage', 2)
        ->assertSet('statusFilter', 'tutup')
        ->assertDontSee('Info Lain')
        ->assertSee('Info Kopi 26');
});

test('pencarian dan filter pendaftar admin tetap tersimpan saat pindah halaman', function () {
    $admin = adminPaginationUser();

    for ($i = 1; $i <= 26; $i++) {
        Registration::create([
            'name'          => 'Kopi '.$i,
            'study_program' => 'TI',
            'whatsapp'      => '08123456789',
            'status'        => 'baru',
        ]);
    }
    Registration::create([
        'name'          => 'Lain',
        'study_program' => 'TI',
        'whatsapp'      => '08123456789',
        'status'        => 'ditolak',
    ]);

    Livewire::actingAs($admin)->test(AdminRegistrations::class)
        ->set('search', 'Kopi')
        ->set('statusFilter', 'baru')
        ->assertSee('Kopi 1')
        ->call('gotoPage', 2)
        ->assertSet('search', 'Kopi')
        ->assertSet('statusFilter', 'baru')
        ->assertDontSee('Lain')
        ->assertSee('Kopi 26');
});

test('pencarian dan filter pengajuan admin tetap tersimpan saat pindah halaman', function () {
    $admin = adminPaginationUser();

    for ($i = 1; $i <= 26; $i++) {
        adminPaginationSubmission('Kopi '.$i);
    }
    adminPaginationSubmission('Lain');

    Livewire::actingAs($admin)->test(AdminSubmissions::class)
        ->set('search', 'Kopi')
        ->set('statusFilter', 'menunggu')
        ->assertSee('Kopi 1')
        ->call('gotoPage', 2)
        ->assertSet('search', 'Kopi')
        ->assertSet('statusFilter', 'menunggu')
        ->assertDontSee('Lain')
        ->assertSee('Kopi 26');
});
