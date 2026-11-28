<?php

use App\Livewire\Admin\Settings;
use App\Models\Business;
use App\Models\BusinessPhoto;
use App\Models\BusinessSubmission;
use App\Models\Division;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\Information;
use App\Models\Member;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

test('impor cadangan dua kali tidak menggandakan data dan tidak menghapus tabel yang absen dari payload', function () {
    $user = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);

    // Data lama pada tabel-tabel yang ikut di-backup: harus hilang setelah impor.
    $oldDivision = Division::create([
        'numeral' => 'I', 'name' => 'Divisi Lama', 'short_name' => 'Lama',
    ]);
    Member::create(['name' => 'Anggota Lama', 'division_id' => $oldDivision->id]);
    Program::create(['division_id' => $oldDivision->id, 'title' => 'Program Lama']);
    Information::create(['title' => 'Informasi Lama', 'category' => 'Pengumuman']);
    $oldAlbum = GalleryAlbum::create(['title' => 'Album Lama']);
    GalleryPhoto::create(['gallery_album_id' => $oldAlbum->id, 'path' => 'albums/lama.jpg']);
    $oldBusiness = Business::create(['name' => 'Usaha Lama']);
    BusinessPhoto::create(['business_id' => $oldBusiness->id, 'path' => 'businesses/lama.jpg']);
    BusinessSubmission::create([
        'brand' => 'Brand Lama', 'category' => 'F&B', 'description' => 'Lama',
        'founder' => 'Pendiri', 'study_program' => 'TI', 'year' => '2026',
        'nim' => '123', 'whatsapp' => '08123456789', 'business_id' => $oldBusiness->id,
    ]);

    // Tabel ini sengaja tidak dimasukkan ke payload; isinya harus tetap ada.
    Registration::create([
        'name' => 'Pendaftar Lama', 'study_program' => 'TI', 'whatsapp' => '08123456789',
    ]);

    $payload = [
        'versi' => 1,
        'settings' => [],
        'divisions' => [[
            'id' => 9001, 'numeral' => 'I', 'name' => 'Divisi Cadangan',
            'short_name' => 'Cadangan', 'sort_order' => 1,
        ]],
        'members' => [[
            'id' => 9001, 'division_id' => 9001, 'group' => 'division',
            'name' => 'Anggota Cadangan',
        ]],
        'programs' => [[
            'id' => 9001, 'division_id' => 9001, 'title' => 'Program Cadangan',
            'status' => 'mendatang',
        ]],
        'information' => [[
            'id' => 9001, 'title' => 'Informasi Cadangan',
            'category' => 'Pengumuman', 'status' => 'buka',
        ]],
        'albums' => [[
            'id' => 9001, 'title' => 'Album Cadangan',
            'photos' => [['path' => 'albums/cadangan.jpg', 'sort_order' => 0]],
        ]],
        'businesses' => [[
            'id' => 9001, 'name' => 'Usaha Cadangan',
            'photos' => [['path' => 'businesses/cadangan.jpg', 'sort_order' => 0]],
        ]],
        'submissions' => [[
            'id' => 9001, 'brand' => 'Brand Cadangan', 'category' => 'F&B',
            'description' => 'Cadangan', 'founder' => 'Pendiri',
            'study_program' => 'TI', 'year' => '2026', 'nim' => '123',
            'whatsapp' => '08123456789', 'status' => 'menunggu',
            'business_id' => 9001, 'photos' => [],
        ]],
        // Sengaja tidak ada kunci 'registrations'.
    ];

    $backupFile = fn () => UploadedFile::fake()->createWithContent(
        'backup.json',
        json_encode($payload, JSON_THROW_ON_ERROR)
    );

    // import() mereset backupFile, jadi berkas harus di-set ulang untuk impor kedua.
    Livewire::actingAs($user)->test(Settings::class)
        ->set('backupFile', $backupFile())
        ->assertHasNoErrors()
        ->set('backupFile', $backupFile())
        ->assertHasNoErrors();

    expect(Division::count())->toBe(1)
        ->and(Division::first()->name)->toBe('Divisi Cadangan')
        ->and(Member::count())->toBe(1)
        ->and(Program::count())->toBe(1)
        ->and(Information::count())->toBe(1)
        ->and(GalleryAlbum::count())->toBe(1)
        ->and(GalleryPhoto::count())->toBe(1)
        ->and(Business::count())->toBe(1)
        ->and(BusinessPhoto::count())->toBe(1)
        ->and(BusinessSubmission::count())->toBe(1)
        ->and(Registration::count())->toBe(1)
        ->and(Registration::first()->name)->toBe('Pendaftar Lama')
        ->and(User::whereKey($user->id)->exists())->toBeTrue();
});

test('business_id ganda di cadangan ditolak sebelum data diubah', function () {
    $user = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);

    Division::create(['numeral' => 'I', 'name' => 'Divisi Lama', 'short_name' => 'Lama']);
    Information::create(['title' => 'Informasi Lama', 'category' => 'Pengumuman']);
    $oldBusiness = Business::create(['name' => 'Usaha Lama']);
    BusinessSubmission::create([
        'brand' => 'Brand Lama', 'category' => 'F&B', 'description' => 'Lama',
        'founder' => 'Pendiri', 'study_program' => 'TI', 'year' => '2026',
        'nim' => '123', 'whatsapp' => '08123456789', 'business_id' => $oldBusiness->id,
    ]);

    $submission = fn (int $id) => [
        'id' => $id, 'brand' => 'Brand '.$id, 'category' => 'F&B',
        'description' => 'Cadangan', 'founder' => 'Pendiri',
        'study_program' => 'TI', 'year' => '2026', 'nim' => '123',
        'whatsapp' => '08123456789', 'status' => 'menunggu',
        'business_id' => 7001, 'photos' => [],
    ];

    $payload = [
        'versi' => 1,
        'settings' => [],
        'information' => [[
            'id' => 7001, 'title' => 'Informasi Cadangan', 'status' => 'buka',
        ]],
        'businesses' => [[
            'id' => 7001, 'name' => 'Usaha Cadangan', 'photos' => [],
        ]],
        'submissions' => [$submission(7001), $submission(7002)],
    ];

    $component = Livewire::actingAs($user)->test(Settings::class)
        ->set('backupFile', UploadedFile::fake()->createWithContent(
            'backup.json',
            json_encode($payload, JSON_THROW_ON_ERROR)
        ))
        ->assertHasErrors('backupFile');

    $message = $component->errors()->get('backupFile')[0];

    expect($message)->toContain('business_id')
        ->and($message)->toContain('7001')
        ->and(Division::first()->name)->toBe('Divisi Lama')
        ->and(Information::first()->title)->toBe('Informasi Lama')
        ->and(Business::first()->name)->toBe('Usaha Lama')
        ->and(BusinessSubmission::count())->toBe(1)
        ->and(BusinessSubmission::first()->brand)->toBe('Brand Lama');
});
