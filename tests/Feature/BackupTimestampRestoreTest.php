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
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

function backupWithTimestampsUser(): User
{
    return User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
}

/** Simpan waktu lama secara eksplisit supaya cadangan punya nilai unik. */
function stampBackupRow($model, string $created, string $updated): void
{
    $model->timestamps = false;
    $model->forceFill(['created_at' => $created, 'updated_at' => $updated])->save();
    $model->timestamps = true;
}

function seedBackupWithTimestamps(): void
{
    $created = '2026-01-02 03:04:05';
    $updated = '2026-01-02 04:05:06';

    $division = Division::create([
        'numeral' => 'I', 'name' => 'Divisi Cadangan', 'short_name' => 'Cadangan', 'sort_order' => 1,
    ]);
    stampBackupRow($division, $created, $updated);

    $member = Member::create([
        'division_id' => $division->id, 'group' => 'division', 'name' => 'Anggota Cadangan', 'mods' => [],
    ]);
    stampBackupRow($member, $created, $updated);

    $program = Program::create([
        'division_id' => $division->id, 'title' => 'Program Cadangan', 'status' => 'mendatang',
    ]);
    stampBackupRow($program, $created, $updated);

    $information = Information::create([
        'title' => 'Informasi Cadangan', 'category' => 'Pengumuman', 'status' => 'buka',
    ]);
    stampBackupRow($information, $created, $updated);

    $album = GalleryAlbum::create(['title' => 'Album Cadangan']);
    stampBackupRow($album, $created, $updated);

    $albumPhoto = GalleryPhoto::create([
        'gallery_album_id' => $album->id, 'path' => 'albums/cadangan.jpg', 'sort_order' => 0,
    ]);
    stampBackupRow($albumPhoto, $created, $updated);

    $business = Business::create(['name' => 'Usaha Cadangan']);
    stampBackupRow($business, $created, $updated);

    $businessPhoto = BusinessPhoto::create([
        'business_id' => $business->id, 'path' => 'businesses/cadangan.jpg', 'sort_order' => 0,
    ]);
    stampBackupRow($businessPhoto, $created, $updated);

    $submission = BusinessSubmission::create([
        'brand' => 'Brand Cadangan', 'category' => 'F&B', 'description' => 'Cadangan',
        'founder' => 'Pendiri', 'study_program' => 'TI', 'year' => '2026',
        'nim' => '123', 'whatsapp' => '08123456789', 'status' => 'menunggu',
        'business_id' => $business->id, 'photos' => [],
    ]);
    stampBackupRow($submission, $created, $updated);

    $registration = Registration::create([
        'name' => 'Pendaftar Cadangan', 'study_program' => 'TI', 'whatsapp' => '08123456789',
    ]);
    stampBackupRow($registration, $created, $updated);
}

function clearBackupTables(): void
{
    BusinessSubmission::query()->delete();
    BusinessPhoto::query()->delete();
    Business::query()->delete();
    GalleryPhoto::query()->delete();
    GalleryAlbum::query()->delete();
    Member::query()->delete();
    Program::query()->delete();
    Division::query()->delete();
    Information::query()->delete();
    Registration::query()->delete();
}

test('impor cadangan di hari berbeda mempertahankan created_at dan updated_at', function () {
    $admin = backupWithTimestampsUser();
    $this->actingAs($admin);

    seedBackupWithTimestamps();

    $response = (new Settings)->export();

    ob_start();
    $response->sendContent();
    $json = ob_get_clean();

    $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

    expect($payload['divisions'][0])->toHaveKey('created_at')
        ->and($payload['albums'][0]['photos'][0])->toHaveKey('created_at');

    // Ekspor di hari 1, impor di hari 2.
    $this->travelTo('2026-01-04 10:00:00');

    clearBackupTables();

    Livewire::actingAs($admin)->test(Settings::class)
        ->set('backupFile', UploadedFile::fake()->createWithContent('backup.json', $json))
        ->assertHasNoErrors();

    $pairs = [
        [Division::first(), $payload['divisions'][0]],
        [Member::first(), $payload['members'][0]],
        [Program::first(), $payload['programs'][0]],
        [Information::first(), $payload['information'][0]],
        [GalleryAlbum::first(), $payload['albums'][0]],
        [GalleryPhoto::first(), $payload['albums'][0]['photos'][0]],
        [Business::first(), $payload['businesses'][0]],
        [BusinessPhoto::first(), $payload['businesses'][0]['photos'][0]],
        [BusinessSubmission::first(), $payload['submissions'][0]],
        [Registration::first(), $payload['registrations'][0]],
    ];

    foreach ($pairs as [$model, $row]) {
        expect($model->created_at->toDateTimeString())->toBe(Carbon::parse($row['created_at'])->toDateTimeString())
            ->and($model->updated_at->toDateTimeString())->toBe(Carbon::parse($row['updated_at'])->toDateTimeString());
    }
});
