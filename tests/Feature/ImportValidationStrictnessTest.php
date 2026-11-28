<?php

use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Team;
use App\Models\Division;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

function importStrictnessAdmin(): User
{
    return User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
}

function importStrictnessFile(string $name, array $payload): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        $name,
        json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
    );
}

function importStrictnessMemberRows(array $overrides = []): array
{
    return [array_merge([
        'group'       => 'division',
        'division'    => 'I',
        'name'        => 'Pengurus Sah',
        'year'        => '2026',
        'sort_order'  => 1,
    ], $overrides)];
}

function importStrictnessBackup(array $divisions): array
{
    return [
        'versi'     => 1,
        'settings'  => [],
        'divisions' => $divisions,
    ];
}

test('struktur.json dengan angkatan bukan empat digit ditolak', function () {
    $admin = importStrictnessAdmin();
    Division::create(['numeral' => 'I', 'name' => 'Divisi I', 'short_name' => 'I']);

    Livewire::actingAs($admin)->test(Team::class)
        ->set('importFile', importStrictnessFile('struktur.json', importStrictnessMemberRows(['year' => '20X6'])))
        ->assertHasErrors('importFile');

    expect(Member::count())->toBe(0);
});

test('struktur.json dengan divisi tidak dikenal ditolak', function () {
    $admin = importStrictnessAdmin();
    Division::create(['numeral' => 'I', 'name' => 'Divisi I', 'short_name' => 'I']);

    Livewire::actingAs($admin)->test(Team::class)
        ->set('importFile', importStrictnessFile('struktur.json', importStrictnessMemberRows(['division' => 'VII'])))
        ->assertHasErrors('importFile');

    expect(Member::count())->toBe(0);
});

test('struktur.json dengan sort_order di luar batas smallint ditolak', function () {
    $admin = importStrictnessAdmin();
    Division::create(['numeral' => 'I', 'name' => 'Divisi I', 'short_name' => 'I']);

    Livewire::actingAs($admin)->test(Team::class)
        ->set('importFile', importStrictnessFile('struktur.json', importStrictnessMemberRows(['sort_order' => 70000])))
        ->assertHasErrors('importFile');

    expect(Member::count())->toBe(0);
});

test('struktur.json yang valid tetap bisa diimpor', function () {
    $admin = importStrictnessAdmin();
    Division::create(['numeral' => 'I', 'name' => 'Divisi I', 'short_name' => 'I']);

    Livewire::actingAs($admin)->test(Team::class)
        ->set('importFile', importStrictnessFile('struktur.json', importStrictnessMemberRows()))
        ->assertHasNoErrors();

    expect(Member::count())->toBe(1)
        ->and(Member::first()->year)->toBe('2026');
});

test('cadangan dengan sort_order divisi di luar batas smallint ditolak', function () {
    $admin = importStrictnessAdmin();
    Division::create(['numeral' => 'I', 'name' => 'Divisi Lama', 'short_name' => 'Lama']);

    $payload = importStrictnessBackup([[
        'id' => 9001, 'numeral' => 'I', 'name' => 'Divisi Baru', 'short_name' => 'Baru',
        'sort_order' => 70000,
    ]]);

    Livewire::actingAs($admin)->test(Settings::class)
        ->set('backupFile', importStrictnessFile('backup.json', $payload))
        ->assertHasErrors('backupFile');

    expect(Division::first()->name)->toBe('Divisi Lama');
});

test('cadangan dengan numeral divisi duplikat ditolak', function () {
    $admin = importStrictnessAdmin();
    Division::create(['numeral' => 'I', 'name' => 'Divisi Lama', 'short_name' => 'Lama']);

    $payload = importStrictnessBackup([
        ['id' => 9001, 'numeral' => 'I', 'name' => 'Divisi Satu', 'short_name' => 'Satu'],
        ['id' => 9002, 'numeral' => 'I', 'name' => 'Divisi Dua', 'short_name' => 'Dua'],
    ]);

    Livewire::actingAs($admin)->test(Settings::class)
        ->set('backupFile', importStrictnessFile('backup.json', $payload))
        ->assertHasErrors('backupFile');

    expect(Division::first()->name)->toBe('Divisi Lama');
});
