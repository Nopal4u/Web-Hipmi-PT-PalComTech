<?php

use App\Livewire\Admin\Businesses as AdminBusinesses;
use App\Livewire\Admin\Submissions as AdminSubmissions;
use App\Livewire\Admin\Team as AdminTeam;
use App\Models\Business;
use App\Models\BusinessPhoto;
use App\Models\BusinessSubmission;
use App\Models\Division;
use App\Models\Member;
use App\Models\User;
use App\Support\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function pngUpload(string $name): UploadedFile
{
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==');

    return UploadedFile::fake()->createWithContent($name, $png);
}

beforeEach(function () {
    Storage::fake('public');

    $this->admin = User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);
});

test('mengganti foto pengurus menghapus file lama', function () {
    $member = Member::create(['name' => 'Anggota', 'photo' => 'members/lama.png']);
    Storage::disk('public')->put('members/lama.png', 'lama');

    Livewire::actingAs($this->admin)->test(AdminTeam::class)
        ->set('photoUploads.'.$member->id, pngUpload('baru.png'));

    expect(Storage::disk('public')->exists('members/lama.png'))->toBeFalse()
        ->and($member->fresh()->photo)->toStartWith('members/');
});

test('menghapus pengurus menghapus fotonya', function () {
    $member = Member::create(['name' => 'Anggota', 'photo' => 'members/foto.png']);
    Storage::disk('public')->put('members/foto.png', 'foto');

    Livewire::actingAs($this->admin)->test(AdminTeam::class)
        ->call('removeMember', $member->id);

    expect(Member::whereKey($member->id)->exists())->toBeFalse()
        ->and(Storage::disk('public')->exists('members/foto.png'))->toBeFalse();
});

test('file yang masih direferensikan pengajuan tidak ikut terhapus saat usaha dihapus', function () {
    $business = Business::create(['name' => 'Usaha']);
    BusinessPhoto::create(['business_id' => $business->id, 'path' => 'shared/foto.png']);
    $submission = BusinessSubmission::create([
        'brand' => 'Brand', 'category' => 'F&B', 'description' => 'Deskripsi',
        'founder' => 'Pendiri', 'study_program' => 'TI', 'year' => '2026',
        'nim' => '123', 'whatsapp' => '08123456789',
        'status' => 'disetujui', 'business_id' => $business->id,
        'photos' => ['shared/foto.png'],
    ]);
    Storage::disk('public')->put('shared/foto.png', 'foto');

    Livewire::actingAs($this->admin)->test(AdminBusinesses::class)
        ->call('delete', $business->id);

    expect(Storage::disk('public')->exists('shared/foto.png'))->toBeTrue()
        ->and($submission->fresh()->status)->toBe('menunggu')
        ->and($submission->fresh()->business_id)->toBeNull();
});

test('reject pengajuan membersihkan file usaha', function () {
    $business = Business::create(['name' => 'Usaha', 'logo' => 'businesses/logo.png']);
    BusinessPhoto::create(['business_id' => $business->id, 'path' => 'businesses/foto.png']);
    $submission = BusinessSubmission::create([
        'brand' => 'Brand', 'category' => 'F&B', 'description' => 'Deskripsi',
        'founder' => 'Pendiri', 'study_program' => 'TI', 'year' => '2026',
        'nim' => '123', 'whatsapp' => '08123456789',
        'status' => 'disetujui', 'business_id' => $business->id,
        'photos' => ['submissions/foto.png'],
    ]);
    Storage::disk('public')->put('businesses/logo.png', 'logo');
    Storage::disk('public')->put('businesses/foto.png', 'foto');
    Storage::disk('public')->put('submissions/foto.png', 'foto');

    Livewire::actingAs($this->admin)->test(AdminSubmissions::class)
        ->call('reject', $submission->id);

    expect(Storage::disk('public')->exists('businesses/logo.png'))->toBeFalse()
        ->and(Storage::disk('public')->exists('businesses/foto.png'))->toBeFalse()
        ->and(Storage::disk('public')->exists('submissions/foto.png'))->toBeTrue()
        ->and($submission->fresh()->status)->toBe('ditolak');
});

test('file baru dibersihkan ketika transaksi gagal', function () {
    expect(fn () => Media::transactionWithFiles(function (array &$paths) {
        $path = 'members/gagal.png';
        Storage::disk('public')->put($path, 'x');
        $paths[] = $path;

        throw new RuntimeException('gagal');
    }))->toThrow(RuntimeException::class);

    expect(Storage::disk('public')->exists('members/gagal.png'))->toBeFalse();
});
