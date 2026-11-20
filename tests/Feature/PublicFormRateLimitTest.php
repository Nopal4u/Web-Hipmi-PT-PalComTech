<?php

use App\Livewire\Businesses;
use App\Livewire\Join;
use App\Models\BusinessSubmission;
use App\Models\Registration;
use Livewire\Livewire;

test('form pendaftaran membatasi tiga submit berhasil dan percobaan gagal tidak menghabiskan jatah', function () {
    $component = Livewire::test(Join::class);

    $component->set('name', 'Salah')
        ->set('whatsapp', '123')
        ->call('submitRegistration')
        ->assertHasErrors('whatsapp')
        ->call('resetForm');

    for ($i = 1; $i <= 3; $i++) {
        $component->set('name', 'Pendaftar '.$i)
            ->set('whatsapp', '08123456789')
            ->call('submitRegistration')
            ->assertHasNoErrors()
            ->call('resetForm');
    }

    $component->set('name', 'Pendaftar Keempat')
        ->set('whatsapp', '08123456789')
        ->call('submitRegistration')
        ->assertHasErrors('name');

    expect(Registration::count())->toBe(3);
});

test('form pengajuan usaha membatasi tiga submit berhasil dan percobaan gagal tidak menghabiskan jatah', function () {
    $component = Livewire::test(Businesses::class);

    $fill = function ($component, string $brand, string $whatsapp) {
        return $component->set('founder', 'Pendiri')
            ->set('study_program', 'Teknik Informatika')
            ->set('year', '2026')
            ->set('nim', '12345678')
            ->set('brand', $brand)
            ->set('category', 'F&B')
            ->set('description', 'Deskripsi usaha')
            ->set('whatsapp', $whatsapp);
    };

    $fill($component, 'Salah', '123')
        ->call('submitBusiness')
        ->assertHasErrors('whatsapp')
        ->call('resetSubmission');

    for ($i = 1; $i <= 3; $i++) {
        $fill($component, 'Usaha '.$i, '08123456789')
            ->call('submitBusiness')
            ->assertHasNoErrors()
            ->call('resetSubmission');
    }

    $fill($component, 'Usaha Keempat', '08123456789')
        ->call('submitBusiness')
        ->assertHasErrors('brand');

    expect(BusinessSubmission::count())->toBe(3);
});
