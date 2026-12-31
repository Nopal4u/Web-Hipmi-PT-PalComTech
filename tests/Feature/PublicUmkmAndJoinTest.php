<?php

use App\Livewire\Businesses;
use App\Livewire\Join;
use App\Models\Business;
use App\Models\Registration;
use Livewire\Livewire;

function umkmBusiness(array $overrides = []): Business
{
    return Business::create(array_merge([
        'name'        => 'Usaha Test',
        'category'    => 'F&B',
        'founder'     => 'Founder Test',
        'description' => 'Deskripsi usaha test.',
        'whatsapp'    => '081234567890',
        'is_active'   => true,
        'sort_order'  => 0,
    ], $overrides));
}

test('halaman UMKM mencari usaha berdasarkan nama, founder, deskripsi, dan kategori', function () {
    umkmBusiness([
        'name'        => 'Kopi Senja',
        'founder'     => 'Ani',
        'category'    => 'F&B',
        'description' => 'Minuman dingin dan kopi susu.',
    ]);
    umkmBusiness([
        'name'        => 'Laundry Express',
        'founder'     => 'Budi',
        'category'    => 'Digital & Jasa IT',
        'description' => 'Jasa cuci sepatu.',
    ]);
    umkmBusiness([
        'name'        => 'Kopi Nonaktif',
        'founder'     => 'Citra',
        'category'    => 'F&B',
        'is_active'   => false,
    ]);

    $byName = Livewire::test(Businesses::class)
        ->set('search', 'kopi')
        ->assertSee('Kopi Senja')
        ->assertDontSee('Laundry Express')
        ->assertDontSee('Kopi Nonaktif');

    expect($byName->viewData('businesses')->pluck('name')->all())->toBe(['Kopi Senja'])
        ->and($byName->viewData('payload')->pluck('name')->all())->toBe(['Kopi Senja']);

    expect(Livewire::test(Businesses::class)->set('search', 'budi')->viewData('businesses')->pluck('name')->all())
        ->toBe(['Laundry Express']);

    expect(Livewire::test(Businesses::class)->set('search', 'cuci sepatu')->viewData('businesses')->pluck('name')->all())
        ->toBe(['Laundry Express']);

    expect(Livewire::test(Businesses::class)->set('search', 'makanan')->viewData('businesses')->pluck('name')->all())
        ->toBe(['Kopi Senja']);

    expect(Livewire::test(Businesses::class)->set('search', 'digital')->viewData('businesses')->pluck('name')->all())
        ->toBe(['Laundry Express']);
});

test('filter kategori UMKM menggabung pencarian, menolak nilai tidak valid, dan bisa direset', function () {
    $kopi = umkmBusiness(['name' => 'Kopi Senja', 'category' => 'F&B', 'description' => 'Kopi susu']);
    $fashion = umkmBusiness(['name' => 'Kopi Fashion', 'category' => 'Fashion & Apparel', 'description' => 'Kaos kopi']);
    umkmBusiness(['name' => 'Kue Rumahan', 'category' => 'F&B', 'description' => 'Kue basah']);

    Livewire::test(Businesses::class)
        ->set('categoryFilter', 'Fashion & Apparel')
        ->assertSee('Kopi Fashion')
        ->assertDontSee('Kopi Senja')
        ->assertDontSee('Kue Rumahan')
        ->set('search', 'kopi')
        ->assertSee('Kopi Fashion')
        ->assertDontSee('Kopi Senja')
        ->set('categoryFilter', 'Kategori Palsu')
        ->assertSet('categoryFilter', 'all')
        ->assertSee('Kopi Senja')
        ->assertSee('Kopi Fashion')
        ->assertDontSee('Kue Rumahan')
        ->call('clearFilters')
        ->assertSet('search', '')
        ->assertSet('categoryFilter', 'all')
        ->assertSee('Kue Rumahan');
});

test('pencarian UMKM memperlakukan wildcard sebagai teks biasa dan menampilkan empty state', function () {
    umkmBusiness(['name' => 'Diskon 100%']);
    umkmBusiness(['name' => 'Kopi Senja']);

    $wildcard = Livewire::test(Businesses::class)->set('search', '%');

    expect($wildcard->viewData('businesses')->pluck('name')->all())->toBe(['Diskon 100%']);

    Livewire::test(Businesses::class)
        ->set('search', 'tidak ditemukan')
        ->assertSee('Belum ada usaha yang cocok')
        ->assertSeeHtml('wire:click="clearFilters"')
        ->call('clearFilters')
        ->assertSee('Kopi Senja')
        ->assertSee('Diskon 100%');
});

test('form bergabung memiliki label, atribut bantu, dan pesan validasi yang jelas', function () {
    Livewire::test(Join::class)
        ->assertSeeHtml('for="join-name"')
        ->assertSeeHtml('id="join-name"')
        ->assertSeeHtml('for="join-study_program"')
        ->assertSeeHtml('for="join-whatsapp"')
        ->assertSeeHtml('for="join-motivation"')
        ->assertSeeHtml('autocomplete="name"')
        ->assertSeeHtml('autocomplete="tel"')
        ->assertSeeHtml('required')
        ->assertSee('(opsional)');

    Livewire::test(Join::class)
        ->set('name', '   ')
        ->set('whatsapp', '08123456789')
        ->call('submitRegistration')
        ->assertHasErrors('name')
        ->assertSee('Nama lengkap wajib diisi.');

    expect(Registration::count())->toBe(0);
});

test('form bergabung merapikan spasi input sebelum menyimpan pendaftaran', function () {
    Livewire::test(Join::class)
        ->set('name', '  Ani Lestari  ')
        ->set('study_program', '  Sistem Informasi 2024  ')
        ->set('whatsapp', ' 0812-3456-789 ')
        ->set('motivation', '  Ingin belajar bisnis.  ')
        ->call('submitRegistration')
        ->assertHasNoErrors()
        ->assertSet('name', 'Ani Lestari');

    $registration = Registration::first();

    expect($registration->name)->toBe('Ani Lestari')
        ->and($registration->study_program)->toBe('Sistem Informasi 2024')
        ->and($registration->whatsapp)->toBe('08123456789')
        ->and($registration->motivation)->toBe('Ingin belajar bisnis.');
});
