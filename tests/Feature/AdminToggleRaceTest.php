<?php

use App\Livewire\Admin\Businesses;
use App\Livewire\Admin\Info;
use App\Livewire\Admin\Programs;
use App\Livewire\Admin\Registrations;
use App\Livewire\Admin\Team;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Division;
use App\Models\Information;
use App\Models\Member;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function toggleRaceAdmin(): User
{
    return User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);
}

/** Interupsi sekali, tepat setelah query pertama yang cocok dijalankan. */
function raceAfterFirstQuery(string $needle, callable $callback): void
{
    $fired = false;
    $inside = false;

    DB::listen(function ($query) use (&$fired, &$inside, $needle, $callback) {
        if ($fired || $inside || ! str_contains($query->sql, $needle)) {
            return;
        }

        $fired = true;
        $inside = true;

        try {
            $callback();
        } finally {
            $inside = false;
        }
    });
}

test('dua klik tutup informasi bersamaan hanya mencatat satu perubahan', function () {
    $admin = toggleRaceAdmin();
    $info = Information::create([
        'title' => 'Informasi Race', 'category' => 'Pengumuman', 'status' => 'buka',
    ]);

    $first = Livewire::actingAs($admin)->test(Info::class);
    $second = Livewire::actingAs($admin)->test(Info::class);

    raceAfterFirstQuery('from "information"', fn () => $second->call('toggleStatus', $info->id));

    $first->call('toggleStatus', $info->id);

    expect($info->fresh()->status)->toBe('tutup')
        ->and(AuditLog::where('module', 'PENGUMUMAN')->count())->toBe(1);
});

test('dua klik tambah dosen bersamaan hanya membuat satu dosen', function () {
    config(['cache.default' => 'database']);

    $admin = toggleRaceAdmin();
    Division::create(['numeral' => 'I', 'name' => 'Divisi I', 'short_name' => 'I']);

    $first = Livewire::actingAs($admin)->test(Team::class);
    $second = Livewire::actingAs($admin)->test(Team::class);

    raceAfterFirstQuery('from "members"', fn () => $second->call('addDosen'));

    $first->call('addDosen');

    expect(Member::where('group', 'dosen')->count())->toBe(1)
        ->and(AuditLog::where('description', 'menambah dosen pembimbing')->count())->toBe(1);
});

test('dua klik tambah anggota divisi bersamaan tidak membuat sort_order bentrok', function () {
    config(['cache.default' => 'database']);

    $admin = toggleRaceAdmin();
    $division = Division::create(['numeral' => 'I', 'name' => 'Divisi I', 'short_name' => 'I']);

    $first = Livewire::actingAs($admin)->test(Team::class);
    $second = Livewire::actingAs($admin)->test(Team::class);

    raceAfterFirstQuery('from "members"', fn () => $second->call('addMember', $division->id));

    $first->call('addMember', $division->id);

    expect(Member::where('division_id', $division->id)->count())->toBe(1)
        ->and(Member::where('division_id', $division->id)->first()->sort_order)->toBe(1);

    // Setelah kunci dilepas, klik berikutnya boleh membuat anggota dengan urutan berikutnya.
    Livewire::actingAs($admin)->test(Team::class)->call('addMember', $division->id);

    expect(Member::where('division_id', $division->id)->orderBy('sort_order')->pluck('sort_order')->all())
        ->toBe([1, 2]);
});

test('dua klik ubah status pendaftar bersamaan hanya mencatat satu perubahan', function () {
    $admin = toggleRaceAdmin();
    $registration = Registration::create([
        'name' => 'Pendaftar Race', 'study_program' => 'TI',
        'whatsapp' => '08123456789', 'status' => 'baru',
    ]);

    $first = Livewire::actingAs($admin)->test(Registrations::class);
    $second = Livewire::actingAs($admin)->test(Registrations::class);

    raceAfterFirstQuery('from "registrations"', fn () => $second->call('updateStatus', $registration->id, 'diterima'));

    $first->call('updateStatus', $registration->id, 'diterima');

    expect($registration->fresh()->status)->toBe('diterima')
        ->and(AuditLog::where('module', 'PENDAFTARAN')->count())->toBe(1);
});

test('dua klik siklus status program bersamaan hanya mencatat satu perubahan', function () {
    $admin = toggleRaceAdmin();
    $division = Division::create(['numeral' => 'I', 'name' => 'Divisi I', 'short_name' => 'I']);
    $program = Program::create([
        'division_id' => $division->id, 'title' => 'Program Race', 'status' => 'mendatang',
    ]);

    $first = Livewire::actingAs($admin)->test(Programs::class);
    $second = Livewire::actingAs($admin)->test(Programs::class);

    raceAfterFirstQuery('from "programs"', fn () => $second->call('cycleStatus', $program->id));

    $first->call('cycleStatus', $program->id);

    expect($program->fresh()->status)->toBe('selesai')
        ->and(AuditLog::where('module', 'PROKER')->count())->toBe(1);
});

test('dua klik status tampil usaha bersamaan hanya mencatat satu perubahan', function () {
    $admin = toggleRaceAdmin();
    $business = Business::create(['name' => 'Usaha Race', 'is_active' => true]);

    $first = Livewire::actingAs($admin)->test(Businesses::class);
    $second = Livewire::actingAs($admin)->test(Businesses::class);

    raceAfterFirstQuery('from "businesses"', fn () => $second->call('toggleActive', $business->id));

    $first->call('toggleActive', $business->id);

    expect($business->fresh()->is_active)->toBeFalse()
        ->and(AuditLog::where('module', 'UMKM')->count())->toBe(1);
});
