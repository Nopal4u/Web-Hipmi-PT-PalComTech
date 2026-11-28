<?php

use App\Livewire\Admin\Gallery;
use App\Livewire\Admin\Info;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Submissions;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function fileLifecycleAdmin(): User
{
    return User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
}

function fileLifecyclePng(string $name): UploadedFile
{
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==');

    return UploadedFile::fake()->createWithContent($name, $png);
}

test('gagal menyimpan informasi tidak menyisakan banner baru', function () {
    Storage::fake('public');

    $admin = fileLifecycleAdmin();
    $info = Information::create([
        'title' => 'Informasi Lama', 'category' => 'Pengumuman',
        'status' => 'buka', 'banner' => 'banners/lama.png',
    ]);
    Storage::disk('public')->put('banners/lama.png', 'lama');

    $component = Livewire::actingAs($admin)->test(Info::class)
        ->set('editingId', $info->id)
        ->set('title', 'Informasi Baru')
        ->set('bannerFile', fileLifecyclePng('baru.png'));

    $thrown = false;

    DB::listen(function ($query) use (&$thrown) {
        if (! $thrown && str_contains($query->sql, 'update "information"')) {
            $thrown = true;

            throw new RuntimeException('gagal update');
        }
    });

    expect(fn () => $component->call('save'))->toThrow(RuntimeException::class);

    expect($thrown)->toBeTrue()
        ->and(Storage::disk('public')->files('banners'))->toBe(['banners/lama.png']);
});

test('menghapus informasi tidak menghapus banner yang masih dipakai informasi lain', function () {
    Storage::fake('public');

    $admin = fileLifecycleAdmin();
    $first = Information::create([
        'title' => 'Pertama', 'category' => 'Pengumuman',
        'status' => 'buka', 'banner' => 'banners/shared.png',
    ]);
    Information::create([
        'title' => 'Kedua', 'category' => 'Pengumuman',
        'status' => 'buka', 'banner' => 'banners/shared.png',
    ]);
    Storage::disk('public')->put('banners/shared.png', 'banner');

    Livewire::actingAs($admin)->test(Info::class)
        ->call('delete', $first->id);

    expect(Information::count())->toBe(1)
        ->and(Storage::disk('public')->exists('banners/shared.png'))->toBeTrue();
});

test('mengganti banner tidak menghapus file yang masih dipakai informasi lain', function () {
    Storage::fake('public');

    $admin = fileLifecycleAdmin();
    $first = Information::create([
        'title' => 'Pertama', 'category' => 'Pengumuman',
        'status' => 'buka', 'banner' => 'banners/shared.png',
    ]);
    Information::create([
        'title' => 'Kedua', 'category' => 'Pengumuman',
        'status' => 'buka', 'banner' => 'banners/shared.png',
    ]);
    Storage::disk('public')->put('banners/shared.png', 'banner');

    Livewire::actingAs($admin)->test(Info::class)
        ->set('editingId', $first->id)
        ->set('title', 'Pertama')
        ->set('bannerFile', fileLifecyclePng('baru.png'))
        ->call('save');

    expect(Storage::disk('public')->exists('banners/shared.png'))->toBeTrue()
        ->and(Information::where('banner', 'banners/shared.png')->count())->toBe(1);
});

test('menghapus album tidak menghapus foto yang masih dipakai album lain', function () {
    Storage::fake('public');

    $admin = fileLifecycleAdmin();
    $first = GalleryAlbum::create(['title' => 'Album Satu']);
    $second = GalleryAlbum::create(['title' => 'Album Dua']);
    GalleryPhoto::create(['gallery_album_id' => $first->id, 'path' => 'gallery/shared.png']);
    GalleryPhoto::create(['gallery_album_id' => $second->id, 'path' => 'gallery/shared.png']);
    Storage::disk('public')->put('gallery/shared.png', 'foto');

    Livewire::actingAs($admin)->test(Gallery::class)
        ->call('delete', $first->id);

    expect(GalleryPhoto::count())->toBe(1)
        ->and(Storage::disk('public')->exists('gallery/shared.png'))->toBeTrue();
});

test('publikasi ulang pengajuan membersihkan foto usaha lama', function () {
    Storage::fake('public');

    $admin = fileLifecycleAdmin();
    $business = Business::create(['name' => 'Usaha', 'is_active' => true]);
    BusinessPhoto::create(['business_id' => $business->id, 'path' => 'businesses/lama.png']);
    Storage::disk('public')->put('businesses/lama.png', 'lama');
    Storage::disk('public')->put('submissions/baru.png', 'baru');

    $submission = BusinessSubmission::create([
        'brand' => 'Brand', 'category' => 'F&B', 'description' => 'Deskripsi',
        'founder' => 'Pendiri', 'study_program' => 'TI', 'year' => '2026',
        'nim' => '123', 'whatsapp' => '08123456789',
        'status' => 'disetujui', 'business_id' => $business->id,
        'photos' => ['submissions/baru.png'],
    ]);

    Livewire::actingAs($admin)->test(Submissions::class)
        ->set('reviewingId', $submission->id)
        ->set('reviewDescription', 'Deskripsi revisi')
        ->set('reviewPhotos', ['submissions/baru.png'])
        ->call('saveReview', true)
        ->assertHasNoErrors();

    expect(BusinessPhoto::where('path', 'businesses/lama.png')->exists())->toBeFalse()
        ->and(Storage::disk('public')->exists('businesses/lama.png'))->toBeFalse()
        ->and(Storage::disk('public')->exists('submissions/baru.png'))->toBeTrue();
});

test('impor cadangan membersihkan file lama yang tidak dipakai lagi', function () {
    Storage::fake('public');

    $admin = fileLifecycleAdmin();

    $oldDivision = Division::create([
        'numeral' => 'I', 'name' => 'Divisi Lama', 'short_name' => 'Lama',
    ]);
    Member::create([
        'name' => 'Anggota Lama', 'division_id' => $oldDivision->id,
        'photo' => 'members/lama.png',
    ]);
    Program::create(['division_id' => $oldDivision->id, 'title' => 'Program Lama']);
    Information::create([
        'title' => 'Informasi Lama', 'category' => 'Pengumuman',
        'status' => 'buka', 'banner' => 'banners/lama.png',
    ]);
    $oldAlbum = GalleryAlbum::create(['title' => 'Album Lama']);
    GalleryPhoto::create(['gallery_album_id' => $oldAlbum->id, 'path' => 'albums/lama.jpg']);
    $oldBusiness = Business::create([
        'name' => 'Usaha Lama', 'logo' => 'businesses/logo-lama.png',
    ]);
    BusinessPhoto::create(['business_id' => $oldBusiness->id, 'path' => 'businesses/lama.jpg']);
    BusinessSubmission::create([
        'brand' => 'Brand Lama', 'category' => 'F&B', 'description' => 'Lama',
        'founder' => 'Pendiri', 'study_program' => 'TI', 'year' => '2026',
        'nim' => '123', 'whatsapp' => '08123456789', 'status' => 'menunggu',
        'business_id' => $oldBusiness->id, 'photos' => ['submissions/lama.jpg'],
    ]);
    Registration::create([
        'name' => 'Pendaftar Lama', 'study_program' => 'TI', 'whatsapp' => '08123456789',
    ]);

    $oldPaths = [
        'members/lama.png', 'banners/lama.png', 'albums/lama.jpg',
        'businesses/logo-lama.png', 'businesses/lama.jpg', 'submissions/lama.jpg',
    ];
    $newPaths = [
        'members/baru.png', 'banners/baru.png', 'albums/baru.jpg',
        'businesses/logo-baru.png', 'businesses/baru.jpg', 'submissions/baru.jpg',
    ];

    foreach (array_merge($oldPaths, $newPaths) as $path) {
        Storage::disk('public')->put($path, 'isi');
    }

    $payload = [
        'versi' => 1,
        'settings' => [],
        'divisions' => [[
            'id' => 9001, 'numeral' => 'I', 'name' => 'Divisi Cadangan',
            'short_name' => 'Cadangan',
        ]],
        'members' => [[
            'id' => 9001, 'division_id' => 9001, 'group' => 'division',
            'name' => 'Anggota Cadangan', 'photo' => 'members/baru.png',
        ]],
        'programs' => [[
            'id' => 9001, 'division_id' => 9001, 'title' => 'Program Cadangan',
            'status' => 'mendatang',
        ]],
        'information' => [[
            'id' => 9001, 'title' => 'Informasi Cadangan', 'category' => 'Pengumuman',
            'status' => 'buka', 'banner' => 'banners/baru.png',
        ]],
        'albums' => [[
            'id' => 9001, 'title' => 'Album Cadangan',
            'photos' => [['path' => 'albums/baru.jpg', 'sort_order' => 0]],
        ]],
        'businesses' => [[
            'id' => 9001, 'name' => 'Usaha Cadangan', 'logo' => 'businesses/logo-baru.png',
            'photos' => [['path' => 'businesses/baru.jpg', 'sort_order' => 0]],
        ]],
        'submissions' => [[
            'id' => 9001, 'brand' => 'Brand Cadangan', 'category' => 'F&B',
            'description' => 'Cadangan', 'founder' => 'Pendiri',
            'study_program' => 'TI', 'year' => '2026', 'nim' => '123',
            'whatsapp' => '08123456789', 'status' => 'menunggu',
            'business_id' => 9001, 'photos' => ['submissions/baru.jpg'],
        ]],
        // registrations sengaja absen supaya datanya (dan file miliknya) tetap utuh.
    ];

    Livewire::actingAs($admin)->test(Settings::class)
        ->set('backupFile', UploadedFile::fake()->createWithContent(
            'backup.json',
            json_encode($payload, JSON_THROW_ON_ERROR)
        ))
        ->assertHasNoErrors();

    foreach ($oldPaths as $path) {
        expect(Storage::disk('public')->exists($path))->toBeFalse();
    }

    foreach ($newPaths as $path) {
        expect(Storage::disk('public')->exists($path))->toBeTrue();
    }

    expect(Registration::first()->name)->toBe('Pendaftar Lama');
});
