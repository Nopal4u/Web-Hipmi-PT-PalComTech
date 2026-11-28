<?php

use App\Livewire\Businesses;
use App\Livewire\Join;
use App\Models\BusinessSubmission;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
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

test('dua instance form pendaftaran dengan IP sama tidak bisa menulis bersamaan', function () {
    $key = 'join-form:'.request()->ip();

    RateLimiter::hit($key, 300);
    RateLimiter::hit($key, 300);

    $form = fn () => Livewire::test(Join::class)
        ->set('name', 'Pendaftar')
        ->set('whatsapp', '08123456789');

    $first = $form();
    $second = $form();

    // Jeda di titik tulis: pada kode lama hits belum bertambah, jadi instance
    // kedua lolos pemeriksaan sebelum instance pertama sempat memanggil hit().
    $inListener = false;

    DB::listen(function ($query) use (&$inListener, $second) {
        if (! $inListener && str_contains($query->sql, 'insert into "registrations"')) {
            $inListener = true;

            try {
                $second->call('submitRegistration');
            } finally {
                $inListener = false;
            }
        }
    });

    $first->call('submitRegistration')->assertHasNoErrors();

    $second->assertHasErrors('name');

    expect(Registration::count())->toBe(1)
        ->and(RateLimiter::attempts($key))->toBe(4);
});

test('dua instance form pengajuan usaha dengan IP sama tidak bisa menulis bersamaan', function () {
    $key = 'business-submit:'.request()->ip();

    RateLimiter::hit($key, 300);
    RateLimiter::hit($key, 300);

    $form = fn () => Livewire::test(Businesses::class)
        ->set('founder', 'Pendiri')
        ->set('study_program', 'TI')
        ->set('year', '2026')
        ->set('nim', '123')
        ->set('brand', 'Usaha')
        ->set('category', 'F&B')
        ->set('description', 'Deskripsi usaha')
        ->set('whatsapp', '08123456789');

    $first = $form();
    $second = $form();

    $inListener = false;

    DB::listen(function ($query) use (&$inListener, $second) {
        if (! $inListener && str_contains($query->sql, 'insert into "business_submissions"')) {
            $inListener = true;

            try {
                $second->call('submitBusiness');
            } finally {
                $inListener = false;
            }
        }
    });

    $first->call('submitBusiness')->assertHasNoErrors();

    $second->assertHasErrors('brand');

    expect(BusinessSubmission::count())->toBe(1)
        ->and(RateLimiter::attempts($key))->toBe(4);
});
