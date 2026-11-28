<?php

use App\Models\Business;
use App\Models\Division;
use App\Models\GalleryAlbum;
use App\Models\Information;
use App\Models\Member;
use App\Models\Program;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\HipmiSeeder;
use Illuminate\Support\Facades\Hash;

function seededCounts(): array
{
    return [
        Division::count(), Member::count(), Program::count(),
        GalleryAlbum::count(), Business::count(), Information::count(),
    ];
}

test('menjalankan seeder dua kali tidak menggandakan data', function () {
    $this->seed(HipmiSeeder::class);
    $first = seededCounts();

    $this->seed(HipmiSeeder::class);

    expect(seededCounts())->toBe($first)
        ->and($first[0])->toBeGreaterThan(0);
});

test('seeder ulang tidak mengubah kredensial admin yang sudah ada', function () {
    $this->seed(HipmiSeeder::class);

    $admin = User::where('email', 'super@hipmi.local')->firstOrFail();
    $admin->update([
        'password'             => Hash::make('sandi-pemilik-rahasia'),
        'role'                 => 'admin_operasional',
        'is_active'            => false,
        'must_change_password' => false,
    ]);

    $this->seed(HipmiSeeder::class);

    $admin->refresh();

    expect(Hash::check('sandi-pemilik-rahasia', $admin->password))->toBeTrue()
        ->and($admin->role)->toBe('admin_operasional')
        ->and((bool) $admin->is_active)->toBeFalse()
        ->and((bool) $admin->must_change_password)->toBeFalse();
});

test('config hipmi.seed tersedia pada boot default tanpa diisi manual', function () {
    $seed = config('hipmi.seed');

    expect($seed)->toBeArray()
        ->and($seed)->toHaveKeys(['admin_password', 'whatsapp', 'email']);
});

test('seeder membaca nilai dari config yang bisa di-cache', function () {
    config([
        'hipmi.seed.admin_password' => 'sandi-dari-config',
        'hipmi.seed.whatsapp'       => '081299990000',
        'hipmi.seed.email'          => 'kontak@example.test',
    ]);

    $this->seed(HipmiSeeder::class);

    $admin = User::where('email', 'super@hipmi.local')->firstOrFail();

    expect(Hash::check('sandi-dari-config', $admin->password))->toBeTrue()
        ->and(Setting::get('whatsapp'))->toBe('081299990000')
        ->and(Setting::get('email'))->toBe('kontak@example.test');
});

test('nilai setting dari seeder langsung terlihat oleh Setting::get', function () {
    Setting::put('site_name', 'Nilai Lama');
    expect(Setting::get('site_name'))->toBe('Nilai Lama');

    $this->seed(HipmiSeeder::class);

    expect(Setting::get('site_name'))->toBe('HIPMI PT PalComTech');
});
