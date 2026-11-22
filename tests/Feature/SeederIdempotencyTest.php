<?php

use App\Models\Business;
use App\Models\Division;
use App\Models\GalleryAlbum;
use App\Models\Information;
use App\Models\Member;
use App\Models\Program;
use App\Models\Setting;
use Database\Seeders\HipmiSeeder;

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

test('nilai setting dari seeder langsung terlihat oleh Setting::get', function () {
    Setting::put('site_name', 'Nilai Lama');
    expect(Setting::get('site_name'))->toBe('Nilai Lama');

    $this->seed(HipmiSeeder::class);

    expect(Setting::get('site_name'))->toBe('HIPMI PT PalComTech');
});
