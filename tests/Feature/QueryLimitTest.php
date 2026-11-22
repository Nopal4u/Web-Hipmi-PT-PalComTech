<?php

use App\Livewire\Admin\Businesses as AdminBusinesses;
use App\Livewire\Admin\Info as AdminInfo;
use App\Livewire\Admin\Registrations as AdminRegistrations;
use App\Livewire\Admin\Submissions as AdminSubmissions;
use App\Livewire\Home;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\Information;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function seedManyHomeRecords(int $count = 60): void
{
    for ($i = 1; $i <= $count; $i++) {
        $album = GalleryAlbum::create([
            'title' => 'Album '.$i,
            'date_label' => 'Januari 2026',
            'category' => 'Internal',
            'color' => '#0D9488',
            'sort_order' => $i,
        ]);

        foreach (range(1, 3) as $photo) {
            GalleryPhoto::create([
                'gallery_album_id' => $album->id,
                'path' => 'albums/'.$i.'-'.$photo.'.jpg',
                'sort_order' => $photo,
            ]);
        }

        Information::create([
            'title' => 'Informasi '.$i,
            'category' => 'Pengumuman',
            'status' => 'buka',
        ]);
    }
}

test('home hanya memuat empat baris sumber meski ratusan data tersedia', function () {
    seedManyHomeRecords();

    expect(GalleryAlbum::count())->toBe(60)
        ->and(Information::count())->toBe(60);

    $queries = [];
    DB::listen(function (QueryExecuted $query) use (&$queries) {
        $queries[] = strtolower($query->sql);
    });

    $component = Livewire::test(Home::class);

    expect($component->viewData('albums'))->toHaveCount(4)
        ->and($component->viewData('information'))->toHaveCount(4)
        ->and($component->viewData('items'))->toHaveCount(4);

    $albumQueries = array_values(array_filter(
        $queries,
        fn (string $sql) => str_contains($sql, 'gallery_albums')
    ));

    expect($albumQueries)->not->toBeEmpty()
        ->and(collect($albumQueries)->every(fn (string $sql) => str_contains($sql, 'limit')))->toBeTrue();
});

test('daftar admin memakai paginasi', function () {
    $admin = User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);

    $cases = [
        [AdminSubmissions::class, 'submissions'],
        [AdminRegistrations::class, 'registrations'],
        [AdminInfo::class, 'items'],
        [AdminBusinesses::class, 'businesses'],
    ];

    foreach ($cases as [$component, $key]) {
        $paginator = Livewire::actingAs($admin)->test($component)->viewData($key);

        expect($paginator)->toBeInstanceOf(LengthAwarePaginator::class)
            ->and($paginator->perPage())->toBe(25);
    }
});
