<?php

use App\Livewire\Admin\Submissions;
use App\Models\Business;
use App\Models\BusinessPhoto;
use App\Models\BusinessSubmission;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function submissionToDelete(array $photos, string $status, string $brand): BusinessSubmission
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
        'status'        => $status,
        'photos'        => $photos,
    ]);
}

function submissionsAdmin(): User
{
    return User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
}

test('hapus pengajuan disetujui tidak menghapus usaha, foto, logo, atau tampilan publik', function () {
    Storage::fake('public');

    $admin = submissionsAdmin();
    $brand = 'Brand Tetap Tayang';
    $logo = 'businesses/logo-bersama.jpg';
    $photo = 'businesses/foto-katalog.jpg';

    Storage::disk('public')->put($logo, 'logo');
    Storage::disk('public')->put($photo, 'foto');

    $submission = submissionToDelete([$logo, $photo], 'menunggu', $brand);

    Livewire::actingAs($admin)->test(Submissions::class)
        ->call('approve', $submission->id);

    $business = Business::firstOrFail();
    $business->update(['logo' => $logo]);

    // Logo memakai path yang sama dengan foto pengajuan, tetapi tidak lagi
    // tercantum sebagai BusinessPhoto.
    BusinessPhoto::where('business_id', $business->id)
        ->where('path', $logo)
        ->delete();

    $this->get('/bisnis-umkm')->assertOk()->assertSee($brand);

    Livewire::actingAs($admin)->test(Submissions::class)
        ->call('delete', $submission->id);

    $freshBusiness = $business->fresh();

    expect(BusinessSubmission::find($submission->id))->toBeNull()
        ->and(Business::count())->toBe(1)
        ->and($freshBusiness->is_active)->toBeTrue()
        ->and($freshBusiness->logo)->toBe($logo)
        ->and(BusinessPhoto::where('business_id', $business->id)->pluck('path')->all())->toContain($photo)
        ->and(Storage::disk('public')->exists($logo))->toBeTrue()
        ->and(Storage::disk('public')->exists($photo))->toBeTrue();

    $this->get('/bisnis-umkm')->assertOk()->assertSee($brand);
});

test('hapus pengajuan tidak menghapus file yang dipakai sebagai logo usaha', function () {
    Storage::fake('public');

    $admin = submissionsAdmin();
    $path = 'businesses/logo-dipakai.jpg';

    Storage::disk('public')->put($path, 'logo');

    Business::create(['name' => 'Usaha Ada', 'logo' => $path, 'is_active' => true]);
    $submission = submissionToDelete([$path], 'menunggu', 'Brand Menunggu');

    Livewire::actingAs($admin)->test(Submissions::class)
        ->call('delete', $submission->id);

    expect(BusinessSubmission::find($submission->id))->toBeNull()
        ->and(Business::first()->logo)->toBe($path)
        ->and(Storage::disk('public')->exists($path))->toBeTrue();
});

test('hapus pengajuan menunggu atau ditolak tetap membersihkan file yang tidak dipakai usaha', function (string $status) {
    Storage::fake('public');

    $admin = submissionsAdmin();
    $path = 'submissions/'.$status.'.jpg';

    Storage::disk('public')->put($path, 'isi');

    $submission = submissionToDelete([$path], $status, 'Brand '.$status);

    Livewire::actingAs($admin)->test(Submissions::class)
        ->call('delete', $submission->id);

    expect(BusinessSubmission::find($submission->id))->toBeNull()
        ->and(Storage::disk('public')->exists($path))->toBeFalse();
})->with(['menunggu', 'ditolak']);
