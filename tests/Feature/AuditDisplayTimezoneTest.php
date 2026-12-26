<?php

use App\Livewire\Admin\Audit;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function auditLogAtThreeUtc(): void
{
    $log = new AuditLog();
    $log->user_id = null;
    $log->actor = 'admin-wib';
    $log->action = 'UPDATE';
    $log->module = 'PENGURUS';
    $log->description = 'catatan waktu';
    $log->created_at = '2026-11-28 03:00:00';
    $log->updated_at = '2026-11-28 03:00:00';
    $log->save();
}

function auditAdmin(): User
{
    return User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
}

test('halaman audit menampilkan waktu dalam WIB tanpa mengubah data UTC', function () {
    auditLogAtThreeUtc();

    Livewire::actingAs(auditAdmin())->test(Audit::class)
        ->assertSee('28 Nov 2026 10:00')
        ->assertSee('WIB');

    expect(DB::table('audit_logs')->first()->created_at)->toBe('2026-11-28 03:00:00');
});

test('ekspor Excel audit memberi label WIB dan waktu setempat', function () {
    auditLogAtThreeUtc();
    $this->actingAs(auditAdmin());

    $response = (new Audit())->export();
    $entries = xlsxFromResponse($response);
    $sheet = $entries['xl/worksheets/sheet1.xml'];

    expect($response->headers->get('content-type'))->toContain('spreadsheetml.sheet')
        ->and($response->headers->get('content-disposition'))->toContain('.xlsx')
        ->and($sheet)->toContain('Waktu (WIB)')
        ->and($sheet)->toContain('2026-11-28 10:00:00 WIB')
        ->and($sheet)->not->toContain('2026-11-28 03:00:00');

    expect(DB::table('audit_logs')->first()->created_at)->toBe('2026-11-28 03:00:00');
});
