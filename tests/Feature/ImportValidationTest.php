<?php

use App\Livewire\Admin\Info as AdminInfo;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Team as AdminTeam;
use App\Models\Division;
use App\Models\Information;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

function validBackupPayload(): array
{
    return [
        'versi'         => 1,
        'settings'      => [],
        'divisions'     => [[
            'id' => 1, 'numeral' => 'I', 'name' => 'Divisi', 'short_name' => 'Div', 'color' => '#2563EB',
        ]],
        'members'       => [[
            'id' => 1, 'division_id' => 1, 'group' => 'division', 'name' => 'Anggota',
        ]],
        'programs'      => [[
            'id' => 1, 'division_id' => 1, 'title' => 'Program', 'status' => 'mendatang',
        ]],
        'information'   => [[
            'id' => 1, 'title' => 'Informasi', 'category' => 'Pengumuman', 'status' => 'buka',
        ]],
        'albums'        => [[
            'id' => 1, 'title' => 'Album', 'photos' => [['path' => 'albums/a.jpg']],
        ]],
        'businesses'    => [[
            'id' => 1, 'name' => 'Usaha', 'photos' => [['path' => 'businesses/a.jpg']],
        ]],
        'submissions'   => [[
            'id' => 1, 'brand' => 'Brand', 'category' => 'F&B', 'description' => 'Deskripsi',
            'founder' => 'Pendiri', 'study_program' => 'TI', 'year' => '2026', 'nim' => '1',
            'whatsapp' => '08123456789', 'status' => 'menunggu', 'business_id' => 1, 'photos' => [],
        ]],
        'registrations' => [[
            'id' => 1, 'name' => 'Pendaftar', 'whatsapp' => '08123456789', 'status' => 'baru',
        ]],
    ];
}

function importBackupPayload(User $admin, array $payload)
{
    return Livewire::actingAs($admin)->test(Settings::class)
        ->set('backupFile', UploadedFile::fake()->createWithContent(
            'backup.json',
            json_encode($payload, JSON_THROW_ON_ERROR)
        ));
}

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);

    $this->sentinel = Division::create([
        'id' => 9001, 'numeral' => 'IX', 'name' => 'Divisi Penjaga', 'short_name' => 'Jaga',
    ]);
});

test('judul informasi melebihi kolom ditolak seluruhnya', function () {
    $payload = validBackupPayload();
    $payload['information'][0]['title'] = str_repeat('a', 256);

    importBackupPayload($this->admin, $payload)->assertHasErrors('backupFile');

    expect(Division::whereKey($this->sentinel->id)->exists())->toBeTrue();
});

test('status informasi di luar enum ditolak', function () {
    $payload = validBackupPayload();
    $payload['information'][0]['status'] = 'bogus';

    importBackupPayload($this->admin, $payload)->assertHasErrors('backupFile');

    expect(Division::whereKey($this->sentinel->id)->exists())->toBeTrue();
});

test('warna divisi berisi css ditolak', function () {
    $payload = validBackupPayload();
    $payload['divisions'][0]['color'] = '#123456;color:red';

    importBackupPayload($this->admin, $payload)->assertHasErrors('backupFile');

    expect(Division::whereKey($this->sentinel->id)->exists())->toBeTrue();
});

test('path foto dengan parent traversal ditolak', function () {
    $payload = validBackupPayload();
    $payload['albums'][0]['photos'][0]['path'] = '../css/hipmi.css';

    importBackupPayload($this->admin, $payload)->assertHasErrors('backupFile');

    expect(Division::whereKey($this->sentinel->id)->exists())->toBeTrue();
});

test('url aksi dengan awalan protokol relatif ditolak', function () {
    $payload = validBackupPayload();
    $payload['information'][0]['action_url'] = '//attacker.example/x';

    importBackupPayload($this->admin, $payload)->assertHasErrors('backupFile');

    expect(Division::whereKey($this->sentinel->id)->exists())->toBeTrue();
});

test('cadangan yang valid bisa diimpor dua kali tanpa menggandakan data', function () {
    $payload = validBackupPayload();

    $component = importBackupPayload($this->admin, $payload)->assertHasNoErrors();

    $component->set('backupFile', UploadedFile::fake()->createWithContent(
        'backup.json',
        json_encode($payload, JSON_THROW_ON_ERROR)
    ))->assertHasNoErrors();

    expect(Division::count())->toBe(1)
        ->and(Division::whereKey($this->sentinel->id)->exists())->toBeFalse();
});

test('impor informasi menolak judul terlalu panjang', function () {
    $sentinel = Information::create([
        'id' => 9001, 'title' => 'Info Penjaga', 'category' => 'Pengumuman',
    ]);

    Livewire::actingAs($this->admin)->test(AdminInfo::class)
        ->set('importFile', UploadedFile::fake()->createWithContent(
            'informasi.json',
            json_encode([['title' => str_repeat('a', 300)]], JSON_THROW_ON_ERROR)
        ))
        ->assertHasErrors('importFile');

    expect(Information::whereKey($sentinel->id)->exists())->toBeTrue();
});

test('impor struktur menolak nama pengurus terlalu panjang', function () {
    $member = Member::create(['name' => 'Anggota Penjaga']);

    Livewire::actingAs($this->admin)->test(AdminTeam::class)
        ->set('importFile', UploadedFile::fake()->createWithContent(
            'struktur.json',
            json_encode([['group' => 'division', 'name' => str_repeat('a', 400)]], JSON_THROW_ON_ERROR)
        ))
        ->assertHasErrors('importFile');

    expect(Member::whereKey($member->id)->exists())->toBeTrue();
});
