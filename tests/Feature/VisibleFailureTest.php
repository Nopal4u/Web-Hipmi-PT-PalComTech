<?php

use App\Livewire\Admin\Submissions;
use App\Livewire\Admin\Team;
use App\Models\AuditLog;
use App\Models\BusinessSubmission;
use App\Models\Division;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

function visibleFailureAdmin(): User
{
    return User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
}

function visibleFailureSubmission(): BusinessSubmission
{
    return BusinessSubmission::create([
        'brand'         => 'Brand Visible',
        'category'      => 'F&B',
        'description'   => 'Deskripsi awal',
        'founder'       => 'Pendiri',
        'study_program' => 'TI',
        'year'          => '2026',
        'nim'           => '123',
        'whatsapp'      => '08123456789',
        'status'        => 'menunggu',
        'photos'        => [],
    ]);
}

test('form review usang menunjukkan pesan dan tidak menimpa simpanan admin lain', function () {
    $admin = visibleFailureAdmin();

    Carbon::setTestNow(Carbon::parse('2026-11-28 09:00:00'));
    $submission = visibleFailureSubmission();

    try {
        // B membuka form lebih dulu, lalu mengetik versi lama.
        $b = Livewire::actingAs($admin)->test(Submissions::class)
            ->call('review', $submission->id)
            ->set('reviewDescription', 'Tulisan B dari form lama')
            ->set('reviewPhotos', []);

        Carbon::setTestNow(Carbon::parse('2026-11-28 09:00:05'));

        // A menyimpan belakangan.
        Livewire::actingAs($admin)->test(Submissions::class)
            ->call('review', $submission->id)
            ->set('reviewDescription', 'Tulisan A dari form baru')
            ->set('reviewPhotos', [])
            ->call('saveReview');

        expect($submission->fresh()->description)->toBe('Tulisan A dari form baru');

        $b->call('saveReview')
            ->assertHasErrors('review')
            ->assertSee('Pengajuan ini sudah diubah admin lain. Tutup lalu buka ulang review sebelum menyimpan.');

        expect($submission->fresh()->description)->toBe('Tulisan A dari form baru');
    } finally {
        Carbon::setTestNow();
    }
});

test('review yang masih mutakhir tetap tersimpan', function () {
    $admin = visibleFailureAdmin();
    $submission = visibleFailureSubmission();

    Livewire::actingAs($admin)->test(Submissions::class)
        ->call('review', $submission->id)
        ->set('reviewDescription', 'Tulisan review normal')
        ->set('reviewPhotos', [])
        ->call('saveReview')
        ->assertHasNoErrors();

    expect($submission->fresh()->description)->toBe('Tulisan review normal');
});

test('lock gagal pada tambah dosen menunjukkan pesan di komponen', function () {
    config(['cache.default' => 'database']);

    $admin = visibleFailureAdmin();
    Division::create(['numeral' => 'I', 'name' => 'Divisi I', 'short_name' => 'I']);

    $lock = Cache::lock('team.add-dosen', 10);

    expect($lock->get())->toBeTrue();

    try {
        Livewire::actingAs($admin)->test(Team::class)
            ->call('addDosen')
            ->assertHasErrors('teamLock')
            ->assertSee('Sedang diproses admin lain, coba lagi sebentar.');

        expect(Member::where('group', 'dosen')->count())->toBe(0)
            ->and(AuditLog::where('description', 'menambah dosen pembimbing')->count())->toBe(0);
    } finally {
        $lock->release();
    }
});

test('lock gagal pada tambah anggota menunjukkan pesan di komponen', function () {
    config(['cache.default' => 'database']);

    $admin = visibleFailureAdmin();
    $division = Division::create(['numeral' => 'I', 'name' => 'Divisi I', 'short_name' => 'I']);

    $lock = Cache::lock('team.add-member.'.$division->id, 10);

    expect($lock->get())->toBeTrue();

    try {
        Livewire::actingAs($admin)->test(Team::class)
            ->call('addMember', $division->id)
            ->assertHasErrors('teamLock')
            ->assertSee('Sedang diproses admin lain, coba lagi sebentar.');

        expect(Member::where('division_id', $division->id)->count())->toBe(0)
            ->and(AuditLog::where('description', 'menambah anggota divisi: '.$division->name)->count())->toBe(0);
    } finally {
        $lock->release();
    }
});
