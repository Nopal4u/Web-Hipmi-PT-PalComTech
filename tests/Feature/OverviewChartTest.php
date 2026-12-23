<?php

use App\Livewire\Admin\Overview;
use App\Models\Business;
use App\Models\BusinessSubmission;
use App\Models\Division;
use App\Models\GalleryAlbum;
use App\Models\Information;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use Livewire\Livewire;

function overviewAdmin(): User
{
    return User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
}

function overviewSubmission(string $status): BusinessSubmission
{
    return BusinessSubmission::create([
        'brand'         => 'Usaha '.$status,
        'category'      => 'F&B',
        'description'   => 'Deskripsi',
        'founder'       => 'Pendiri',
        'study_program' => 'TI',
        'year'          => '2026',
        'nim'           => '123',
        'whatsapp'      => '08123456789',
        'status'        => $status,
    ]);
}

test('halaman ringkasan mengirim data grafik sesuai isi database', function () {
    $division = Division::create([
        'numeral'    => 'I',
        'name'       => 'Divisi Test',
        'short_name' => 'Test',
    ]);

    Business::create(['name' => 'Usaha Aktif', 'is_active' => true]);
    Business::create(['name' => 'Usaha Nonaktif', 'is_active' => false]);

    overviewSubmission('menunggu');
    overviewSubmission('menunggu');
    overviewSubmission('disetujui');
    overviewSubmission('ditolak');

    GalleryAlbum::create(['title' => 'Album 1']);

    Program::create(['division_id' => $division->id, 'title' => 'Proker 1', 'status' => 'berjalan']);
    Program::create(['division_id' => $division->id, 'title' => 'Proker 2', 'status' => 'selesai']);
    Program::create(['division_id' => $division->id, 'title' => 'Proker 3', 'status' => 'mendatang']);

    Information::create(['title' => 'Info 1', 'status' => 'buka']);
    Information::create(['title' => 'Info 2', 'status' => 'tutup']);

    Registration::create(['name' => 'Pendaftar 1', 'whatsapp' => '08123456789', 'status' => 'baru']);
    Registration::create(['name' => 'Pendaftar 2', 'whatsapp' => '08123456789', 'status' => 'dihubungi']);
    Registration::create(['name' => 'Pendaftar 3', 'whatsapp' => '08123456789', 'status' => 'diterima']);
    Registration::create(['name' => 'Pendaftar 4', 'whatsapp' => '08123456789', 'status' => 'ditolak']);

    $component = Livewire::actingAs(overviewAdmin())->test(Overview::class);
    $chartData = $component->viewData('chartData');

    expect($chartData['overview'])->toBe([
        ['label' => 'Bisnis UMKM', 'total' => 2, 'note' => '1 aktif'],
        ['label' => 'Pengajuan', 'total' => 4, 'note' => '2 menunggu'],
        ['label' => 'Galeri', 'total' => 1, 'note' => 'album dokumentasi'],
        ['label' => 'Proker', 'total' => 3, 'note' => '1 berjalan'],
        ['label' => 'Informasi', 'total' => 2, 'note' => '1 aktif'],
        ['label' => 'Pendaftar', 'total' => 4, 'note' => '1 baru'],
    ])
        ->and($chartData['statuses']['submissions']['labels'])->toBe(['Menunggu Review', 'Disetujui & Live', 'Ditolak'])
        ->and($chartData['statuses']['submissions']['values'])->toBe([2, 1, 1])
        ->and($chartData['statuses']['submissions']['colors'])->toBe(['#F59E0B', '#10B981', '#EF4444'])
        ->and($chartData['statuses']['registrations']['labels'])->toBe(['Baru', 'Dihubungi', 'Diterima', 'Ditolak'])
        ->and($chartData['statuses']['registrations']['values'])->toBe([1, 1, 1, 1])
        ->and($chartData['statuses']['programs']['labels'])->toBe(['Sedang Berjalan', 'Selesai', 'Mendatang'])
        ->and($chartData['statuses']['programs']['values'])->toBe([1, 1, 1])
        ->and($chartData['statuses']['programs']['colors'])->toBe(['#2563EB', '#10B981', '#F59E0B']);
});

test('halaman ringkasan menampilkan wadah grafik dan tab distribusi status', function () {
    Livewire::actingAs(overviewAdmin())->test(Overview::class)
        ->assertSee('Statistik Data Portal HIPMI')
        ->assertSee('Distribusi Status')
        ->assertSee('Pengajuan UMKM')
        ->assertSee('Pendaftaran Anggota')
        ->assertSee('Program Kerja')
        ->assertSeeHtml('id="ov-chart-overview"')
        ->assertSeeHtml('id="ov-chart-status"')
        ->assertSeeHtml('id="ov-chart-data"')
        ->assertSee('Belum ada data');
});

test('halaman ringkasan mengirim nilai nol saat database kosong', function () {
    $component = Livewire::actingAs(overviewAdmin())->test(Overview::class);
    $chartData = $component->viewData('chartData');

    expect(array_column($chartData['overview'], 'total'))->toBe([0, 0, 0, 0, 0, 0])
        ->and($chartData['statuses']['submissions']['values'])->toBe([0, 0, 0])
        ->and($chartData['statuses']['registrations']['values'])->toBe([0, 0, 0, 0])
        ->and($chartData['statuses']['programs']['values'])->toBe([0, 0, 0]);
});

test('tamu diarahkan ke halaman login saat membuka ringkasan', function () {
    $this->get(route('admin.overview'))->assertRedirect(route('login'));
});
