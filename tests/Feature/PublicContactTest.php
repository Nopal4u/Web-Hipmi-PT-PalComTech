<?php

use App\Livewire\Home;
use App\Livewire\InformationPage;
use App\Livewire\Join;
use App\Models\Information;
use App\Models\Setting;
use Database\Seeders\HipmiSeeder;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;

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

test('beranda menampilkan CTA utama ke halaman bergabung dan program kerja', function () {
    $html = Livewire::test(Home::class)->html();

    expect($html)->toContain('class="cta"')
        ->toContain('Gabung HIPMI')
        ->toContain('Lihat Program Kerja')
        ->toContain('href="'.route('join').'"')
        ->toContain('href="'.route('programs').'"');
});

test('nomor WhatsApp placeholder dianggap kosong dan nomor valid dinormalisasi', function () {
    Setting::put('whatsapp', '62000000000');
    expect(Setting::whatsappNumber())->toBe('');

    Setting::put('whatsapp', '0812-3456-7890');
    expect(Setting::whatsappNumber())->toBe('6281234567890');
});

test('nomor WhatsApp placeholder tidak bocor ke halaman publik', function () {
    Setting::put('whatsapp', '62000000000');

    $info = Information::create([
        'title' => 'Info Tanpa Tautan',
        'category' => 'Open Recruitment',
        'status' => 'buka',
        'summary' => 'Ringkasan',
    ]);

    $home = Livewire::test(Home::class);
    expect($home->viewData('waNumber'))->toBe('')
        ->and($home->viewData('infoPayload')->first()['wa_url'])->toBe('');

    $infoPage = Livewire::test(InformationPage::class);
    expect($infoPage->viewData('waNumber'))->toBe('')
        ->and($infoPage->viewData('payload')->firstWhere('id', $info->id)['wa_url'])->toBe('');

    Livewire::test(Join::class)
        ->set('name', 'Calon Anggota')
        ->set('whatsapp', '08123456789')
        ->call('submitRegistration')
        ->assertHasNoErrors()
        ->assertSet('confirmUrl', '')
        ->assertDontSee('Konfirmasi via WhatsApp');
});

test('halaman bergabung menyembunyikan kontak dummy saat pengaturan kosong', function () {
    Setting::put('email', '');
    Setting::put('instagram', '');
    Setting::put('secretariat', '');

    $html = Livewire::test(Join::class)->html();

    expect($html)->not->toContain('info@hipmipt.org')
        ->not->toContain('@hipmipt')
        ->not->toContain('Gedung Kemahasiswaan')
        ->not->toContain('class="ct"');
});

test('halaman bergabung menampilkan kontak nyata dari pengaturan', function () {
    Setting::put('email', 'halo@example.test');
    Setting::put('instagram', '@hipmi.contoh');
    Setting::put('secretariat', 'Sekretariat Gedung Serbaguna Lantai 2');

    $html = Livewire::test(Join::class)->html();

    expect($html)->toContain('mailto:halo@example.test')
        ->toContain('https://instagram.com/hipmi.contoh')
        ->toContain('@hipmi.contoh')
        ->toContain('Gedung Serbaguna Lantai 2');
});

test('migrasi pembersihan menghapus placeholder WhatsApp dan tautan form contoh', function () {
    Setting::put('whatsapp', '62000000000');

    $info = Information::create([
        'title' => 'Open Recruitment Lama',
        'category' => 'Open Recruitment',
        'status' => 'tutup',
        'action_label' => 'Daftar Sekarang',
        'action_url' => 'https://forms.gle/contohFormOprec',
    ]);

    $migration = require database_path('migrations/2026_12_31_000001_bersihkan_placeholder_publik.php');
    $migration->up();

    expect(Setting::get('whatsapp'))->toBe('')
        ->and($info->fresh()->action_url)->toBe('');
});
