<?php

use App\Livewire\Admin\Overview;
use App\Models\AuditLog;
use App\Models\BusinessSubmission;
use App\Models\Division;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use Livewire\Livewire;

function actionCenterUser(string $role): User
{
    return User::factory()->create([
        'role'                 => $role,
        'is_active'            => true,
        'must_change_password' => false,
    ]);
}

function actionCenterSubmission(string $brand, string $status = 'menunggu'): BusinessSubmission
{
    return BusinessSubmission::create([
        'brand'         => $brand,
        'category'      => 'F&B',
        'description'   => 'Deskripsi',
        'founder'       => 'Pendiri '.$brand,
        'study_program' => 'Sistem Informasi',
        'year'          => '2026',
        'nim'           => '123',
        'whatsapp'      => '08123456789',
        'status'        => $status,
    ]);
}

function actionCenterRegistration(string $name, string $status = 'baru'): Registration
{
    return Registration::create([
        'name'          => $name,
        'study_program' => 'Informatika',
        'whatsapp'      => '08123456789',
        'status'        => $status,
    ]);
}

function actionCenterProgram(Division $division, string $title, string $status = 'berjalan'): Program
{
    return Program::create([
        'division_id' => $division->id,
        'title'       => $title,
        'schedule'    => 'Nov 2026',
        'status'      => $status,
    ]);
}

test('grid kelola modul hilang dan panel pusat tindak lanjut tampil', function () {
    Livewire::actingAs(actionCenterUser('super_admin'))
        ->test(Overview::class)
        ->assertDontSee('Kelola modul')
        ->assertSee('Perlu Tindakan Segera')
        ->assertSee('Aktivitas Terbaru')
        ->assertSee('Antrean pengajuan');
});

test('super admin melihat antrean menunggu, pendaftar baru, dan aktivitas terbaru', function () {
    $division = Division::create(['numeral' => 'I', 'name' => 'Divisi Test', 'short_name' => 'Test']);

    actionCenterSubmission('Usaha Menunggu');
    actionCenterSubmission('Usaha Disetujui', 'disetujui');

    actionCenterRegistration('Pendaftar Baru');
    actionCenterRegistration('Pendaftar Ditolak', 'ditolak');

    AuditLog::create([
        'actor'       => 'superadmin',
        'action'      => 'UPDATE',
        'module'      => 'PENGUMUMAN',
        'description' => 'memperbarui informasi: Info Rahasia',
    ]);

    actionCenterProgram($division, 'Proker Berjalan');

    $component = Livewire::actingAs(actionCenterUser('super_admin'))->test(Overview::class);

    $component
        ->assertSee('Usaha Menunggu')
        ->assertDontSee('Usaha Disetujui')
        ->assertSee('Pendaftar Baru')
        ->assertDontSee('Pendaftar Ditolak')
        ->assertSee('memperbarui informasi: Info Rahasia')
        ->assertSee('https://wa.me/628123456789', false)
        ->assertSeeHtml('href="'.route('admin.submissions').'"')
        ->assertSeeHtml('href="'.route('admin.registrations').'"')
        ->assertSeeHtml('href="'.route('admin.audit').'"');

    expect($component->viewData('pendingSubmissionQueue'))->toHaveCount(1)
        ->and($component->viewData('newRegistrationQueue'))->toHaveCount(1)
        ->and($component->viewData('recentLogs'))->toHaveCount(1)
        ->and($component->viewData('chartData')['overview'][1]['note'])->toBe('1 menunggu')
        ->and($component->viewData('chartData')['overview'][5]['note'])->toBe('1 baru');
});

test('admin operasional melihat antrean dan proker tanpa aktivitas audit', function () {
    $division = Division::create(['numeral' => 'II', 'name' => 'Divisi Media', 'short_name' => 'Media']);

    actionCenterSubmission('Usaha Menunggu');
    actionCenterRegistration('Pendaftar Baru');
    AuditLog::create([
        'actor'       => 'superadmin',
        'action'      => 'DELETE',
        'module'      => 'PROKER',
        'description' => 'menghapus program kerja: Rahasia Audit',
    ]);
    actionCenterProgram($division, 'Proker Berjalan', 'berjalan');
    actionCenterProgram($division, 'Proker Mendatang', 'mendatang');
    actionCenterProgram($division, 'Proker Selesai', 'selesai');

    Livewire::actingAs(actionCenterUser('admin_operasional'))
        ->test(Overview::class)
        ->assertSee('Usaha Menunggu')
        ->assertSee('Pendaftar Baru')
        ->assertSee('Proker Berjalan')
        ->assertSee('Proker Mendatang')
        ->assertDontSee('Proker Selesai')
        ->assertSee('Proker Berjalan')
        ->assertDontSee('Aktivitas Terbaru')
        ->assertDontSee('Rahasia Audit');
});

test('admin media melihat kartu info antrean dan daftar proker', function () {
    $division = Division::create(['numeral' => 'III', 'name' => 'Divisi Media', 'short_name' => 'Media']);

    actionCenterSubmission('Usaha Menunggu');
    actionCenterRegistration('Pendaftar Baru');
    actionCenterProgram($division, 'Proker Media');

    Livewire::actingAs(actionCenterUser('admin_media'))
        ->test(Overview::class)
        ->assertSee('Tidak ada antrean inbox untuk divisi Anda.')
        ->assertDontSee('Usaha Menunggu')
        ->assertDontSee('Pendaftar Baru')
        ->assertSee('Proker Media');
});

test('admin umkm tidak menerima data pendaftar, audit, maupun proker', function () {
    $division = Division::create(['numeral' => 'IV', 'name' => 'Divisi Test', 'short_name' => 'Test']);

    actionCenterSubmission('Usaha UMKM Menunggu');
    actionCenterRegistration('Pendaftar Rahasia');
    AuditLog::create([
        'actor'       => 'superadmin',
        'action'      => 'APPROVE',
        'module'      => 'PENGAJUAN',
        'description' => 'menyetujui pengajuan: Rahasia Audit',
    ]);
    actionCenterProgram($division, 'Proker Rahasia');

    $component = Livewire::actingAs(actionCenterUser('admin_umkm'))->test(Overview::class);

    $component
        ->assertSee('Usaha UMKM Menunggu')
        ->assertDontSee('Pendaftar Rahasia')
        ->assertDontSee('Rahasia Audit')
        ->assertDontSee('Proker Rahasia')
        ->assertSee('Tidak ada aktivitas yang dapat ditampilkan untuk divisi Anda.');

    expect($component->viewData('newRegistrationQueue'))->toHaveCount(0)
        ->and($component->viewData('recentLogs'))->toHaveCount(0)
        ->and($component->viewData('activePrograms'))->toHaveCount(0);
});

test('panel menampilkan pesan kosong saat belum ada data', function () {
    Livewire::actingAs(actionCenterUser('super_admin'))
        ->test(Overview::class)
        ->assertSee('Tidak ada pengajuan usaha yang menunggu review.')
        ->assertSee('Tidak ada pendaftar baru yang menunggu.')
        ->assertSee('Belum ada aktivitas tercatat.');

    Livewire::actingAs(actionCenterUser('admin_media'))
        ->test(Overview::class)
        ->assertSee('Belum ada proker berjalan atau mendatang.');
});

test('antrean dibatasi lima item terbaru dan log dibatasi enam item terbaru', function () {
    $admin = actionCenterUser('super_admin');

    for ($i = 1; $i <= 7; $i++) {
        $submission = actionCenterSubmission('Usaha '.$i);
        BusinessSubmission::whereKey($submission->id)->update(['created_at' => now()->subMinutes(10 - $i)]);
    }

    for ($i = 1; $i <= 7; $i++) {
        $log = AuditLog::create([
            'actor'       => 'superadmin',
            'action'      => 'UPDATE',
            'module'      => 'PENGUMUMAN',
            'description' => 'Aktivitas '.$i,
        ]);
        AuditLog::whereKey($log->id)->update(['created_at' => now()->subMinutes(10 - $i)]);
    }

    $component = Livewire::actingAs($admin)->test(Overview::class);
    $queue = $component->viewData('pendingSubmissionQueue');
    $logs = $component->viewData('recentLogs');

    expect($queue)->toHaveCount(5)
        ->and($queue->first()->brand)->toBe('Usaha 7')
        ->and($logs)->toHaveCount(6)
        ->and($logs->first()->description)->toBe('Aktivitas 7');
});
