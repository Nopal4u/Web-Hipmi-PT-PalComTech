<?php

use App\Livewire\Businesses;
use App\Livewire\Join;
use App\Models\BusinessSubmission;
use App\Models\Registration;
use Livewire\Livewire;

test('nomor WhatsApp dengan pemisah disimpan dalam bentuk digit saja', function () {
    Livewire::test(Join::class)
        ->set('name', 'Pendaftar')
        ->set('whatsapp', '+62 812-3456-7890')
        ->call('submitRegistration')
        ->assertHasNoErrors();

    expect(Registration::first()->whatsapp)->toBe('6281234567890');
});

test('nomor WhatsApp dengan digit kurang dari delapan ditolak sebelum disimpan', function () {
    Livewire::test(Join::class)
        ->set('name', 'Pendaftar')
        ->set('whatsapp', '1234 567')
        ->call('submitRegistration')
        ->assertHasErrors('whatsapp');

    expect(Registration::count())->toBe(0);
});

test('pengajuan usaha menyimpan nomor WhatsApp yang sudah dinormalisasi', function () {
    Livewire::test(Businesses::class)
        ->set('founder', 'Pendiri')
        ->set('study_program', 'Teknik Informatika')
        ->set('year', '2026')
        ->set('nim', '12345678')
        ->set('brand', 'Usaha Satu')
        ->set('category', 'F&B')
        ->set('description', 'Deskripsi usaha')
        ->set('whatsapp', '(0812) 3456-7890')
        ->call('submitBusiness')
        ->assertHasNoErrors();

    expect(BusinessSubmission::first()->whatsapp)->toBe('081234567890');
});

test('pengajuan usaha dengan digit WhatsApp kurang dari delapan ditolak', function () {
    Livewire::test(Businesses::class)
        ->set('founder', 'Pendiri')
        ->set('study_program', 'Teknik Informatika')
        ->set('year', '2026')
        ->set('nim', '12345678')
        ->set('brand', 'Usaha Satu')
        ->set('category', 'F&B')
        ->set('description', 'Deskripsi usaha')
        ->set('whatsapp', '1234 567')
        ->call('submitBusiness')
        ->assertHasErrors('whatsapp');

    expect(BusinessSubmission::count())->toBe(0);
});
