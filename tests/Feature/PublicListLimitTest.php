<?php

use App\Livewire\Businesses;
use App\Livewire\InformationPage;
use App\Models\Business;
use App\Models\Information;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function seedPublicLists(int $total): void
{
    $seeded = max(Information::count(), Business::count());

    for ($i = $seeded + 1; $i <= $total; $i++) {
        Information::create([
            'title'    => 'Informasi '.$i,
            'category' => 'Pengumuman',
        ]);

        Business::create([
            'name'      => 'Usaha '.$i,
            'category'  => 'F&B',
            'is_active' => true,
        ]);
    }
}

function publicQueries(string $table): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();

    Livewire::test($table === 'information' ? InformationPage::class : Businesses::class);

    $queries = collect(DB::getQueryLog())
        ->filter(fn (array $query) => str_contains(strtolower($query['query']), 'from "'.$table.'"'))
        ->pluck('query')
        ->all();

    DB::disableQueryLog();

    return $queries;
}

test('halaman informasi merender maksimal 200 baris dengan jumlah query tetap', function () {
    seedPublicLists(3);
    $few = publicQueries('information');

    seedPublicLists(250);
    $many = publicQueries('information');

    $component = Livewire::test(InformationPage::class);

    expect($component->viewData('items'))->toHaveCount(200)
        ->and($component->viewData('payload'))->toHaveCount(200)
        ->and(substr_count($component->html(), '<article class="card inf-card"'))->toBe(200)
        ->and(count($many))->toBe(count($few))
        ->and(collect($many)->every(fn (string $sql) => str_contains(strtolower($sql), 'limit')))->toBeTrue();
});

test('halaman bisnis umkm merender maksimal 200 baris dengan jumlah query tetap', function () {
    seedPublicLists(3);
    $few = publicQueries('businesses');

    seedPublicLists(250);
    $many = publicQueries('businesses');

    $component = Livewire::test(Businesses::class);

    expect($component->viewData('businesses'))->toHaveCount(200)
        ->and($component->viewData('payload'))->toHaveCount(200)
        ->and(substr_count($component->html(), '<article class="card"'))->toBe(200)
        ->and(count($many))->toBe(count($few))
        ->and(collect($many)->every(fn (string $sql) => str_contains(strtolower($sql), 'limit')))->toBeTrue();
});
