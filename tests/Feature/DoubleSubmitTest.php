<?php

use App\Livewire\Businesses;
use App\Livewire\Join;
use App\Models\BusinessSubmission;
use App\Models\Registration;
use Livewire\Livewire;

test('form pendaftaran publik tidak membuat duplikat saat submit dipanggil dua kali', function () {
    Livewire::test(Join::class)
        ->set('name', 'Pendaftar Satu')
        ->set('whatsapp', '08123456789')
        ->call('submitRegistration')
        ->assertHasNoErrors()
        ->call('submitRegistration');

    expect(Registration::count())->toBe(1);
});

test('form pengajuan usaha publik tidak membuat duplikat saat submit dipanggil dua kali', function () {
    Livewire::test(Businesses::class)
        ->set('founder', 'Pendiri Satu')
        ->set('study_program', 'Teknik Informatika')
        ->set('year', '2026')
        ->set('nim', '12345678')
        ->set('brand', 'Usaha Satu')
        ->set('category', 'F&B')
        ->set('description', 'Deskripsi usaha')
        ->set('whatsapp', '08123456789')
        ->call('submitBusiness')
        ->assertHasNoErrors()
        ->call('submitBusiness');

    expect(BusinessSubmission::count())->toBe(1);
});
