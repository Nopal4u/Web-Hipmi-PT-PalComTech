<?php

use App\Models\Information;
use App\Models\Setting;
use Database\Seeders\HipmiSeeder;

test('seeder tidak menulis kontak dummy maupun tautan form contoh', function () {
    $this->seed(HipmiSeeder::class);

    expect(Setting::get('whatsapp'))->toBe('')
        ->and(Setting::get('email'))->toBe('')
        ->and(Information::where('action_url', 'like', '%forms.gle%')->exists())->toBeFalse();
});

test('halaman publik tidak menampilkan tautan kontak kosong', function () {
    Setting::put('whatsapp', '');
    Setting::put('email', '');

    $this->get('/')->assertOk()->assertDontSee('wa.me/');
    $this->get('/bergabung')->assertOk()->assertDontSee('Konfirmasi via WhatsApp');
});
