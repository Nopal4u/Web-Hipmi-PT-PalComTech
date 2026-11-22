<?php

use App\Livewire\Admin\Businesses as AdminBusinesses;
use App\Livewire\Admin\Gallery as AdminGallery;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
});

test('warna usaha harus berupa hex enam digit', function () {
    Livewire::actingAs($this->admin)->test(AdminBusinesses::class)
        ->set('name', 'Usaha')
        ->set('founder', 'Pendiri')
        ->set('description', 'Deskripsi')
        ->set('whatsapp', '08123456789')
        ->set('color', '#123456;color:red')
        ->call('save')
        ->assertHasErrors('color');

    Livewire::actingAs($this->admin)->test(AdminBusinesses::class)
        ->set('name', 'Usaha')
        ->set('founder', 'Pendiri')
        ->set('description', 'Deskripsi')
        ->set('whatsapp', '08123456789')
        ->set('color', '#10B981')
        ->call('save')
        ->assertHasNoErrors();
});

test('warna album galeri harus berupa hex enam digit', function () {
    Livewire::actingAs($this->admin)->test(AdminGallery::class)
        ->set('title', 'Album')
        ->set('color', '#123456;color:red')
        ->call('save')
        ->assertHasErrors('color');

    Livewire::actingAs($this->admin)->test(AdminGallery::class)
        ->set('title', 'Album')
        ->set('color', '#0D9488')
        ->call('save')
        ->assertHasNoErrors();
});
