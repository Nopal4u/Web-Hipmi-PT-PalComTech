<?php

use App\Livewire\Admin\Audit;
use App\Livewire\Admin\Registrations;
use App\Livewire\Admin\Submissions;
use App\Livewire\Admin\Team;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
});

test('menambah modul pengurus dicatat di audit log', function () {
    $member = Member::create(['name' => 'Pengurus', 'profile_type' => 'mahasiswa']);

    Livewire::actingAs($this->admin)->test(Team::class)
        ->call('addModule', $member->id, 'bisnis');

    expect(AuditLog::where('module', 'PENGURUS')
        ->where('description', 'menambah modul bisnis untuk pengurus #'.$member->id)
        ->exists())->toBeTrue();
});

test('ekspor pendaftar memakai label modul pendaftaran', function () {
    Livewire::actingAs($this->admin)->test(Registrations::class)
        ->call('export');

    expect(AuditLog::where('action', 'EXPORT')
        ->where('module', 'PENDAFTARAN')
        ->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'EXPORT')->where('module', 'PENGAJUAN')->exists())->toBeFalse();
});

test('ekspor pengajuan tetap memakai label modul pengajuan', function () {
    Livewire::actingAs($this->admin)->test(Submissions::class)
        ->call('export');

    expect(AuditLog::where('action', 'EXPORT')
        ->where('module', 'PENGAJUAN')
        ->exists())->toBeTrue();
});

test('halaman audit memakai pagination 50 baris', function () {
    foreach (range(1, 55) as $i) {
        AuditLog::record('UPDATE', 'PENGURUS', 'catatan '.$i, $this->admin);
    }

    Livewire::actingAs($this->admin)->test(Audit::class)
        ->assertViewHas('logs', fn ($logs) => $logs->total() === 55
            && $logs->perPage() === 50
            && $logs->count() === 50)
        ->assertSee('Next');
});
