<?php

use App\Models\Information;
use App\Models\Setting;
use Database\Seeders\HipmiSeeder;
use Illuminate\Support\Facades\Blade;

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

test('footer publik memakai gaya dark executive dengan tautan utama', function () {
    $html = Blade::render('<x-site-footer />');

    expect($html)->toContain('class="ft-dark"')
        ->toContain('class="w ft-top"')
        ->toContain('class="w ft-bot"')
        ->toContain('Lapor Bug')
        ->toContain(route('report-bug'))
        ->toContain('class="ft-admin"')
        ->toContain(route('admin.login'));

    $this->get('/')
        ->assertOk()
        ->assertSee('ft-dark', false)
        ->assertSee('Lapor Bug');
});

test('footer publik menampilkan kontak dinamis dari pengaturan', function () {
    Setting::put('secretariat', 'Gedung Serbaguna Lantai 2');
    Setting::put('email', 'sekretariat@example.test');
    Setting::put('instagram', '@hipmi.pt');

    $html = Blade::render('<x-site-footer />');

    expect($html)->toContain('Sekretariat Gedung Serbaguna Lantai 2')
        ->toContain('mailto:sekretariat@example.test')
        ->toContain('https://instagram.com/hipmi.pt')
        ->toContain('@hipmi.pt');
});

test('footer publik menyembunyikan kontak kosong dan tetap menampilkan lapor bug', function () {
    Setting::put('secretariat', '');
    Setting::put('email', '');
    Setting::put('instagram', '');

    $html = Blade::render('<x-site-footer />');

    expect($html)->not->toContain('class="ft-meta"')
        ->not->toContain('https://instagram.com/')
        ->toContain('Lapor Bug');
});

test('footer publik meng-escape data kontak dan menormalkan label sekretariat', function () {
    Setting::put('secretariat', '<script>alert(1)</script>');
    Setting::put('email', 'test@example.test');

    $html = Blade::render('<x-site-footer />');

    expect($html)->toContain('Sekretariat &lt;script&gt;alert(1)&lt;/script&gt;')
        ->not->toContain('<script>alert(1)</script>');
});

test('footer publik tidak menampilkan tautan WhatsApp', function () {
    Setting::put('whatsapp', '081234567890');

    $html = Blade::render('<x-site-footer />');

    expect($html)->not->toContain('WhatsApp')
        ->not->toContain('wa.me');
});
