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

test('ekspor CSV audit memberi label WIB dan waktu setempat', function () {
    auditLogAtThreeUtc();
    $this->actingAs(auditAdmin());

    $response = (new Audit())->export();

    ob_start();
    $response->sendContent();
    $csv = ob_get_clean();

    expect($csv)->toContain('Waktu (WIB)')
        ->and($csv)->toContain('2026-11-28 10:00:00 WIB')
        ->and($csv)->not->toContain('2026-11-28 03:00:00');

    expect(DB::table('audit_logs')->first()->created_at)->toBe('2026-11-28 03:00:00');
});
