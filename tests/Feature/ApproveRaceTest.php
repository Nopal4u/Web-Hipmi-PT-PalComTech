<?php

use App\Livewire\Admin\Submissions;
use App\Models\Business;
use App\Models\BusinessPhoto;
use App\Models\BusinessSubmission;
use App\Models\User;
use Livewire\Livewire;

function pendingSubmission(array $photos = []): BusinessSubmission
{
    return BusinessSubmission::create([
        'brand'         => 'Brand',
        'category'      => 'F&B',
        'description'   => 'Deskripsi',
        'founder'       => 'Pendiri',
        'study_program' => 'TI',
        'year'          => '2026',
        'nim'           => '123',
        'whatsapp'      => '08123456789',
        'status'        => 'menunggu',
        'photos'        => $photos,
    ]);
}

function approvePublisher(): ReflectionMethod
{
    $publish = new ReflectionMethod(Submissions::class, 'publishSubmission');
    $publish->setAccessible(true);

    return $publish;
}

test('approve dengan state basi tidak membuat usaha duplikat', function () {
    User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);

    $submission = pendingSubmission(['submissions/satu.jpg', 'submissions/dua.jpg']);
    $stale = $submission->fresh();

    $publish = approvePublisher();
    $component = new Submissions;

    $publish->invoke($component, $submission);
    $photoIds = BusinessPhoto::pluck('id')->all();
    $publish->invoke($component, $stale);

    $fresh = $submission->fresh();
    $business = Business::firstOrFail();

    expect(Business::count())->toBe(1)
        ->and(BusinessSubmission::count())->toBe(1)
        ->and($fresh->status)->toBe('disetujui')
        ->and($fresh->business_id)->toBe($business->id)
        ->and($business->is_active)->toBeTrue()
        ->and(BusinessPhoto::where('business_id', $business->id)->count())->toBe(2)
        ->and(BusinessPhoto::pluck('id')->all())->toBe($photoIds);
});

test('approve basi setelah reject tidak menghidupkan pengajuan yang ditolak', function () {
    $admin = User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);
    $submission = pendingSubmission(['submissions/satu.jpg']);

    Livewire::actingAs($admin)->test(Submissions::class)
        ->call('approve', $submission->id);

    $stale = $submission->fresh();

    Livewire::actingAs($admin)->test(Submissions::class)
        ->call('reject', $submission->id);

    approvePublisher()->invoke(new Submissions, $stale);

    $fresh = $submission->fresh();

    expect($fresh->status)->toBe('ditolak')
        ->and($fresh->business_id)->toBeNull()
        ->and(Business::count())->toBe(0)
        ->and(BusinessPhoto::count())->toBe(0);
});

test('reject pada pengajuan disetujui menyembunyikan usaha dari halaman publik', function () {
    $admin = User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);
    $submission = pendingSubmission(['submissions/satu.jpg']);
    $brand = 'Brand Unik Reject Publik';
    $submission->update(['brand' => $brand]);

    Livewire::actingAs($admin)->test(Submissions::class)
        ->call('approve', $submission->id);

    $businessId = $submission->fresh()->business_id;

    expect(Business::whereKey($businessId)->where('is_active', true)->exists())->toBeTrue();

    $this->get('/bisnis-umkm')->assertOk()->assertSee($brand);

    Livewire::actingAs($admin)->test(Submissions::class)
        ->call('reject', $submission->id);

    expect($submission->fresh()->status)->toBe('ditolak')
        ->and($submission->fresh()->business_id)->toBeNull()
        ->and(Business::whereKey($businessId)->where('is_active', true)->exists())->toBeFalse();

    $this->get('/bisnis-umkm')->assertOk()->assertDontSee($brand);
});

test('reject dengan komponen basi tetap menyembunyikan usaha dari halaman publik', function () {
    $admin = User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);
    $submission = pendingSubmission(['submissions/satu.jpg']);
    $brand = 'Brand Unik Reject Basi';
    $submission->update(['brand' => $brand]);

    // Komponen ini dibuat sebelum approve, jadi state-nya basi saat reject dipanggil.
    $staleComponent = Livewire::actingAs($admin)->test(Submissions::class);

    Livewire::actingAs($admin)->test(Submissions::class)
        ->call('approve', $submission->id);

    $businessId = $submission->fresh()->business_id;

    $staleComponent->call('reject', $submission->id);

    expect($submission->fresh()->status)->toBe('ditolak')
        ->and($submission->fresh()->business_id)->toBeNull()
        ->and(Business::whereKey($businessId)->where('is_active', true)->exists())->toBeFalse();

    $this->get('/bisnis-umkm')->assertOk()->assertDontSee($brand);
});
