<?php

use App\Livewire\Home;
use Database\Seeders\HipmiSeeder;
use Livewire\Livewire;

test('beranda menampilkan metrik nyata dari data seed', function () {
    $this->seed(HipmiSeeder::class);

    $component = Livewire::test(Home::class);
    $html = $component->html();

    expect($component->viewData('metrics'))->toBe([
        'members'   => 35,
        'divisions' => 6,
        'programs'  => 7,
        'businesses' => 3,
    ])
        ->and($html)->toContain('data-n="35"')
        ->and($html)->toContain('data-n="6"')
        ->and($html)->toContain('data-n="7"')
        ->and($html)->toContain('data-n="3"')
        ->and($html)->not->toContain('data-n="30"')
        ->and($html)->not->toContain('data-n="24"')
        ->and($html)->not->toContain('data-n="100"')
        ->and(substr_count($html, 'class="met-card"'))->toBe(4)
        ->and(substr_count($html, 'class="met-ic"'))->toBe(4)
        ->and($html)->toContain('class="met met-bento"')
        ->and($html)->toContain('Anggota mahasiswa &amp; founder')
        ->and($html)->toContain('Aktif berkarya di kampus')
        ->and($html)->toContain('Divisi strategis')
        ->and($html)->toContain('Kaderisasi hingga UMKM')
        ->and($html)->toContain('Program kerja &amp; workshop')
        ->and($html)->toContain('Agenda tahun kepengurusan')
        ->and($html)->toContain('Usaha anggota aktif')
        ->and($html)->toContain('Terverifikasi di katalog')
        ->and($html)->toContain('style="--mc:#2563EB"')
        ->and($html)->toContain('style="--mc:#8B5CF6"')
        ->and($html)->toContain('style="--mc:#F59E0B"')
        ->and($html)->toContain('style="--mc:#10B981"');
});
