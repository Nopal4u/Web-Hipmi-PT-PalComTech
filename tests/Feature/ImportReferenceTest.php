<?php

use App\Livewire\Admin\Settings;
use App\Models\Business;
use App\Models\BusinessSubmission;
use App\Models\Division;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

function importPayload(array $overrides = []): array
{
    return array_merge([
        'versi'    => 1,
        'settings' => [],
        'divisions' => [[
            'id' => 1, 'numeral' => 'I', 'name' => 'Divisi', 'short_name' => 'Div',
        ]],
        'members' => [[
            'id' => 1, 'division_id' => 1, 'name' => 'Anggota',
        ]],
        'businesses' => [[
            'id' => 1, 'name' => 'Usaha',
        ]],
    ], $overrides);
}

function importViaComponent(User $admin, array $payload)
{
    return Livewire::actingAs($admin)->test(Settings::class)
        ->set('backupFile', UploadedFile::fake()->createWithContent(
            'backup.json',
            json_encode($payload, JSON_THROW_ON_ERROR)
        ));
}

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);
});

test('member yang merujuk divisi absen ditolak dan database utuh', function () {
    $sentinel = Division::create(['id' => 9001, 'numeral' => 'IX', 'name' => 'Jaga', 'short_name' => 'Jaga']);

    importViaComponent($this->admin, importPayload([
        'divisions' => [],
        'members'   => [[
            'id' => 1, 'division_id' => 99, 'name' => 'Anggota',
        ]],
    ]))->assertHasErrors('backupFile');

    expect(Division::whereKey($sentinel->id)->exists())->toBeTrue()
        ->and(Member::count())->toBe(0);
});

test('program yang merujuk divisi absen ditolak', function () {
    importViaComponent($this->admin, importPayload([
        'programs' => [[
            'id' => 1, 'division_id' => 99, 'title' => 'Program',
        ]],
    ]))->assertHasErrors('backupFile');

    expect(Division::count())->toBe(0);
});

test('submission disetujui tanpa usaha ditolak', function () {
    importViaComponent($this->admin, importPayload([
        'submissions' => [[
            'id' => 1, 'brand' => 'Brand', 'category' => 'F&B',
            'description' => 'Deskripsi', 'founder' => 'Pendiri',
            'study_program' => 'TI', 'year' => '2026', 'nim' => '123',
            'whatsapp' => '08123456789', 'status' => 'disetujui',
        ]],
    ]))->assertHasErrors('backupFile');

    expect(BusinessSubmission::count())->toBe(0);
});

test('impor usaha tanpa submission mengembalikan submission lama ke menunggu', function () {
    $business = Business::create(['name' => 'Usaha Lama']);
    $submission = BusinessSubmission::create([
        'brand' => 'Brand Lama', 'category' => 'F&B', 'description' => 'Lama',
        'founder' => 'Pendiri', 'study_program' => 'TI', 'year' => '2026',
        'nim' => '123', 'whatsapp' => '08123456789',
        'status' => 'disetujui', 'business_id' => $business->id,
    ]);

    importViaComponent($this->admin, importPayload([
        'divisions' => [],
        'members'   => [],
    ]))->assertHasNoErrors();

    expect($submission->fresh()->status)->toBe('menunggu')
        ->and($submission->fresh()->business_id)->toBeNull()
        ->and(Business::whereKey($business->id)->exists())->toBeFalse();
});

test('payload konsisten tetap berhasil diimpor', function () {
    importViaComponent($this->admin, importPayload([
        'submissions' => [[
            'id' => 1, 'brand' => 'Brand', 'category' => 'F&B',
            'description' => 'Deskripsi', 'founder' => 'Pendiri',
            'study_program' => 'TI', 'year' => '2026', 'nim' => '123',
            'whatsapp' => '08123456789', 'status' => 'disetujui', 'business_id' => 1,
        ]],
    ]))->assertHasNoErrors();

    expect(Business::count())->toBe(1)
        ->and(BusinessSubmission::first()->business_id)->toBe(1);
});
