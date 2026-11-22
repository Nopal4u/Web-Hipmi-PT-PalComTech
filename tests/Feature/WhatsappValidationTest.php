<?php

use App\Livewire\Admin\Businesses as AdminBusinesses;
use App\Models\Business;
use App\Models\User;
use Livewire\Livewire;

function whatsappAdmin(): User
{
    return User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);
}

test('nomor whatsapp bukan angka ditolak', function () {
    Livewire::actingAs(whatsappAdmin())->test(AdminBusinesses::class)
        ->set('name', 'Usaha')
        ->set('founder', 'Pendiri')
        ->set('description', 'Deskripsi')
        ->set('whatsapp', '----------')
        ->call('save')
        ->assertHasErrors('whatsapp');

    expect(Business::count())->toBe(0);
});

test('nomor whatsapp dinormalisasi sebelum disimpan', function () {
    Livewire::actingAs(whatsappAdmin())->test(AdminBusinesses::class)
        ->set('name', 'Usaha')
        ->set('founder', 'Pendiri')
        ->set('description', 'Deskripsi')
        ->set('whatsapp', '0812-3456-7890')
        ->call('save')
        ->assertHasNoErrors();

    $business = Business::firstOrFail();

    expect($business->whatsapp)->toBe('081234567890')
        ->and($business->waNumber())->toBe('6281234567890')
        ->and($business->waLink())->toStartWith('https://wa.me/6281234567890?');
});

test('nomor whatsapp tidak valid tidak menghasilkan tautan wa.me kosong', function () {
    $business = Business::create(['name' => 'Usaha', 'whatsapp' => '----------']);

    expect($business->waLink())->toBe('');
});
