<?php

use App\Livewire\Admin\Audit;
use App\Livewire\Admin\Registrations;
use App\Livewire\Admin\Submissions;
use App\Models\AuditLog;
use App\Models\BusinessSubmission;
use App\Models\Registration;
use App\Models\User;

function excelExportAdmin(): User
{
    return User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
}

test('ekspor Excel pendaftar rapi, memakai WIB, dan mengikuti filter aktif', function () {
    $this->actingAs(excelExportAdmin());

    $baru = Registration::create([
        'name'          => 'Pendaftar Baru',
        'study_program' => 'Teknik Informatika 2024',
        'whatsapp'      => '081234567890',
        'motivation'    => 'Ingin belajar bisnis',
        'status'        => 'baru',
    ]);
    $baru->forceFill(['created_at' => '2026-11-28 03:00:00', 'updated_at' => '2026-11-28 03:00:00'])->save();

    Registration::create([
        'name'          => 'Pendaftar Ditolak',
        'study_program' => 'Sistem Informasi 2023',
        'whatsapp'      => '089999999999',
        'status'        => 'ditolak',
    ]);

    $component = new Registrations();
    $component->statusFilter = 'baru';
    $response = $component->export();
    $entries = xlsxFromResponse($response);
    $sheet = $entries['xl/worksheets/sheet1.xml'];

    expect(array_keys($entries))->toContain(
        '[Content_Types].xml',
        '_rels/.rels',
        'xl/workbook.xml',
        'xl/styles.xml',
        'xl/worksheets/sheet1.xml'
    )
        ->and($response->headers->get('content-type'))->toContain('spreadsheetml.sheet')
        ->and($response->headers->get('content-disposition'))->toContain('pendaftar-hipmi-')
        ->and($response->headers->get('content-disposition'))->toContain('.xlsx')
        ->and($entries['xl/workbook.xml'])->toContain('name="Pendaftar"')
        ->and($entries['xl/styles.xml'])->toContain('wrapText="1"')
        ->and($sheet)->toContain('Waktu Daftar (WIB)')
        ->and($sheet)->toContain('Program Studi &amp; Angkatan')
        ->and($sheet)->toContain('2026-11-28 10:00:00 WIB')
        ->and($sheet)->toContain('Pendaftar Baru')
        ->and($sheet)->toContain('081234567890')
        ->and($sheet)->toContain('Baru')
        ->and($sheet)->toContain('<pane ySplit="1"')
        ->and($sheet)->toContain('<autoFilter ref="A1:G2"/>')
        ->and($sheet)->not->toContain('Pendaftar Ditolak')
        ->and($sheet)->not->toContain('2026-11-28 03:00:00');
});

test('ekspor Excel pengajuan memuat kolom lengkap, NIM teks, dan mengikuti pencarian', function () {
    $this->actingAs(excelExportAdmin());

    $match = BusinessSubmission::create([
        'brand'         => 'Kopi Nusantara',
        'category'      => 'F&B',
        'description'   => 'Kopi lokal',
        'founder'       => 'Sari',
        'study_program' => 'Manajemen Bisnis',
        'year'          => '2024',
        'nim'           => '0012345678',
        'whatsapp'      => '081234567890',
        'instagram'     => 'kopinusantara',
        'status'        => 'menunggu',
        'photos'        => ['submissions/a.jpg', 'submissions/b.jpg'],
    ]);
    $match->forceFill(['created_at' => '2026-11-28 03:00:00', 'updated_at' => '2026-11-28 03:00:00'])->save();

    BusinessSubmission::create([
        'brand'         => 'Usaha Lain',
        'category'      => 'Jasa',
        'description'   => 'Lain',
        'founder'       => 'Budi',
        'study_program' => 'Akuntansi',
        'year'          => '2023',
        'nim'           => '0099999999',
        'whatsapp'      => '089999999999',
        'status'        => 'ditolak',
        'photos'        => [],
    ]);

    $component = new Submissions();
    $component->search = 'Kopi';
    $entries = xlsxFromResponse($component->export());
    $sheet = $entries['xl/worksheets/sheet1.xml'];

    expect($entries['xl/workbook.xml'])->toContain('name="Pengajuan UMKM"')
        ->and($sheet)->toContain('Nama Brand')
        ->and($sheet)->toContain('Jumlah Foto')
        ->and($sheet)->toContain('2026-11-28 10:00:00 WIB')
        ->and($sheet)->toContain('Kopi Nusantara')
        ->and($sheet)->toContain('0012345678')
        ->and($sheet)->toContain('081234567890')
        ->and($sheet)->toContain('Menunggu Review')
        ->and($sheet)->toContain('<c r="M2" s="2"><v>2</v></c>')
        ->and($sheet)->not->toContain('Usaha Lain');
});

test('ekspor Excel audit mengikuti filter aktif', function () {
    $this->actingAs(excelExportAdmin());

    AuditLog::create([
        'actor'       => 'admin',
        'action'      => 'UPDATE',
        'module'      => 'PENGURUS',
        'description' => 'catatan yang dicari',
    ]);
    AuditLog::create([
        'actor'       => 'admin',
        'action'      => 'EXPORT',
        'module'      => 'PENGATURAN',
        'description' => 'catatan lain',
    ]);

    $component = new Audit();
    $component->actionFilter = 'UPDATE';
    $entries = xlsxFromResponse($component->export());
    $sheet = $entries['xl/worksheets/sheet1.xml'];

    expect($entries['xl/workbook.xml'])->toContain('name="Audit Log"')
        ->and($sheet)->toContain('catatan yang dicari')
        ->and($sheet)->not->toContain('catatan lain');
});

test('ekspor Excel menyimpan teks berisiko sebagai teks biasa, bukan formula', function () {
    $this->actingAs(excelExportAdmin());

    Registration::create([
        'name'          => '=HYPERLINK("http://evil.test","klik")',
        'study_program' => '+SUM(1,1)',
        'whatsapp'      => '081234567890',
        'motivation'    => '@cmd',
        'status'        => 'baru',
    ]);

    $component = new Registrations();
    $entries = xlsxFromResponse($component->export());
    $sheet = $entries['xl/worksheets/sheet1.xml'];

    expect($sheet)->toContain('=HYPERLINK(&quot;http://evil.test&quot;,&quot;klik&quot;)')
        ->and($sheet)->toContain('+SUM(1,1)')
        ->and($sheet)->toContain('@cmd')
        ->and($sheet)->not->toContain('<f>')
        ->and($sheet)->not->toContain('<f ');
});
