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
        ->and($html)->not->toContain('data-n="100"');
});
