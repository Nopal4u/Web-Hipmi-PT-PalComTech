<?php

use App\Livewire\Programs;
use App\Models\Division;
use App\Models\Program;
use App\Models\Setting;
use Livewire\Livewire;

function programsPageDivision(array $overrides = []): Division
{
    return Division::create(array_merge([
        'numeral'     => 'I',
        'name'        => 'Divisi Test',
        'short_name'  => 'Test',
        'color'       => '#2563EB',
        'icon'        => 'M4 19h16',
        'leader_name' => 'Ketua Test',
        'sort_order'  => 1,
    ], $overrides));
}

function programsPageProgram(Division $division, array $overrides = []): Program
{
    return Program::create(array_merge([
        'division_id' => $division->id,
        'title'       => 'Program Test',
        'description' => 'Deskripsi program test.',
        'schedule'    => 'OKT 2026',
        'audience'    => 'Mahasiswa umum',
        'status'      => 'mendatang',
        'sort_order'  => 0,
    ], $overrides));
}

test('halaman program kerja merender ringkasan progres dan kartu visual terurut', function () {
    Setting::put('whatsapp', '081234567890');

    $kaderisasi = programsPageDivision([
        'name'        => 'Organisasi, Kaderisasi & Keanggotaan',
        'short_name'  => 'Kaderisasi',
        'color'       => '#2563EB',
        'icon'        => 'M4 19h16M6 19V9l6-5 6 5v10M10 19v-6h4v6',
        'leader_name' => 'Lulu',
        'sort_order'  => 1,
    ]);

    $hukum = programsPageDivision([
        'numeral'     => 'II',
        'name'        => 'Perindustrian, Perdagangan, Pasar Modal & Hukum',
        'short_name'  => 'Hukum & Pasar Modal',
        'color'       => '#8B5CF6',
        'icon'        => 'M4 4h16v12H8l-4 4V4z',
        'leader_name' => 'Fairuz',
        'sort_order'  => 2,
    ]);

    programsPageProgram($kaderisasi, [
        'title'       => 'Program Pertama',
        'description' => 'Deskripsi pertama.',
        'status'      => 'berjalan',
        'sort_order'  => 1,
    ]);
    programsPageProgram($hukum, [
        'title'       => 'Program Kedua',
        'description' => 'Deskripsi kedua.',
        'status'      => 'mendatang',
        'sort_order'  => 2,
    ]);
    programsPageProgram($hukum, [
        'title'       => 'Program Ketiga',
        'description' => 'Deskripsi ketiga.',
        'status'      => 'selesai',
        'sort_order'  => 0,
    ]);
    programsPageProgram($kaderisasi, [
        'title'       => 'Program Keempat',
        'description' => 'Deskripsi keempat.',
        'status'      => 'selesai',
        'sort_order'  => 2,
    ]);

    $this->get('/program-kerja')
        ->assertOk()
        ->assertSee('Agenda per bidang')
        ->assertSee('Program Pertama')
        ->assertSee('Lulu')
        ->assertSee('pk-card', false);

    $component = Livewire::test(Programs::class);

    expect($component->viewData('statusCounts'))->toBe([
        'berjalan'  => 1,
        'mendatang' => 1,
        'selesai'   => 2,
    ])->and($component->viewData('programs')->pluck('title')->all())->toBe([
        'Program Ketiga',
        'Program Pertama',
        'Program Keempat',
        'Program Kedua',
    ]);

    $component->assertSeeHtml('class="pk-grid"')
        ->assertSeeHtml('class="pk-card"')
        ->assertSee('Ringkasan progres program kerja')
        ->assertSee('Kaderisasi')
        ->assertSee('Hukum & Pasar Modal')
        ->assertSee('Lulu')
        ->assertSee('Fairuz')
        ->assertSee('Lihat detail')
        ->assertSeeHtml('style="--c:#2563EB"')
        ->assertSeeHtml('style="--c:#8B5CF6"')
        ->assertSee('M4 4h16v12H8l-4 4V4z', false);
});

test('filter bidang, filter status, dan kombinasinya memfilter daftar program', function () {
    $kaderisasi = programsPageDivision(['short_name' => 'Kaderisasi', 'sort_order' => 1]);
    $umkm = programsPageDivision(['numeral' => 'II', 'short_name' => 'UMKM', 'sort_order' => 2]);

    programsPageProgram($kaderisasi, ['title' => 'A Berjalan', 'status' => 'berjalan', 'sort_order' => 1]);
    programsPageProgram($kaderisasi, ['title' => 'A Selesai', 'status' => 'selesai', 'sort_order' => 2]);
    programsPageProgram($umkm, ['title' => 'B Mendatang', 'status' => 'mendatang', 'sort_order' => 3]);
    programsPageProgram($umkm, ['title' => 'B Berjalan', 'status' => 'berjalan', 'sort_order' => 4]);

    $component = Livewire::test(Programs::class);

    $component->set('filter', (string) $kaderisasi->id);

    expect($component->viewData('programs')->pluck('title')->all())->toBe(['A Berjalan', 'A Selesai'])
        ->and($component->viewData('statusCounts'))->toBe(['berjalan' => 2, 'mendatang' => 1, 'selesai' => 1]);

    $component->set('filter', 'all')
        ->set('statusFilter', 'berjalan');

    expect($component->viewData('programs')->pluck('title')->all())->toBe(['A Berjalan', 'B Berjalan']);

    $component->set('filter', (string) $umkm->id)
        ->set('statusFilter', 'selesai');

    expect($component->viewData('programs'))->toBeEmpty();
    $component->assertSeeHtml('class="pk-empty"');

    $component->set('filter', 'all')
        ->set('statusFilter', 'all');

    expect($component->viewData('programs'))->toHaveCount(4);
});

test('nilai filter yang tidak valid dikembalikan ke bawaan', function () {
    Livewire::test(Programs::class)
        ->set('filter', '999999')
        ->assertSet('filter', 'all')
        ->set('statusFilter', 'tidak-ada')
        ->assertSet('statusFilter', 'all')
        ->set('viewMode', 'daftar')
        ->assertSet('viewMode', 'grid');
});

test('toggle grid dan timeline mengganti tampilan program', function () {
    $division = programsPageDivision(['short_name' => 'Kajian', 'leader_name' => 'Ricky']);
    programsPageProgram($division, [
        'title'       => 'Kajian Ekonomi Digital',
        'description' => 'Deskripsi lengkap kajian ekonomi digital.',
        'schedule'    => 'NOV 2026',
        'status'      => 'mendatang',
    ]);

    $component = Livewire::test(Programs::class)
        ->assertSeeHtml('class="pk-grid"')
        ->assertDontSeeHtml('class="pk-timeline"');

    $component->set('viewMode', 'timeline')
        ->assertSet('viewMode', 'timeline')
        ->assertSeeHtml('class="pk-timeline"')
        ->assertSeeHtml('class="pk-tl-item"')
        ->assertDontSeeHtml('class="pk-grid"')
        ->assertSee('Deskripsi lengkap kajian ekonomi digital.')
        ->assertSee('NOV 2026')
        ->assertSee('Ricky');

    $component->set('viewMode', 'grid')
        ->assertSeeHtml('class="pk-grid"')
        ->assertDontSeeHtml('class="pk-timeline"');
});

test('modal detail menampilkan informasi lengkap, tautan WhatsApp aman, dan menutup dengan benar', function () {
    Setting::put('whatsapp', '0812-3456-7890');

    $division = programsPageDivision([
        'name'        => 'Perindustrian, Perdagangan, Pasar Modal & Hukum',
        'short_name'  => 'Hukum & Pasar Modal',
        'color'       => '#8B5CF6',
        'leader_name' => 'Fairuz',
    ]);

    $program = programsPageProgram($division, [
        'title'       => 'Workshop Legalitas Usaha',
        'description' => "Baris satu.\nBaris dua <script>alert('xss')</script>",
        'schedule'    => 'DES 2026',
        'audience'    => 'Anggota & umum',
        'status'      => 'mendatang',
    ]);

    $component = Livewire::test(Programs::class)
        ->assertDontSeeHtml('class="pk-modal-backdrop"')
        ->call('selectProgram', $program->id)
        ->assertSet('selectedProgramId', $program->id)
        ->assertSeeHtml('class="pk-modal-backdrop"')
        ->assertSeeHtml('role="dialog"')
        ->assertSeeHtml('aria-modal="true"')
        ->assertSee('Workshop Legalitas Usaha')
        ->assertSee('Perindustrian, Perdagangan, Pasar Modal & Hukum')
        ->assertSee('Fairuz')
        ->assertSee('DESKRIPSI & OUTPUT KEGIATAN')
        ->assertSee('Baris satu.<br />', false)
        ->assertSee('&lt;script&gt;', false)
        ->assertDontSee("<script>alert('xss')</script>", false)
        ->assertSee('https://wa.me/6281234567890?text=', false)
        ->assertSeeHtml('target="_blank"')
        ->assertSeeHtml('rel="noopener noreferrer"')
        ->assertSeeHtml('wire:keydown.escape.window="closeProgram"')
        ->assertSeeHtml('wire:click.self="closeProgram"')
        ->assertSeeHtml('pk-modal-open')
        ->assertSeeHtml('focus({ preventScroll: true })');

    $component->call('closeProgram')
        ->assertSet('selectedProgramId', null)
        ->assertDontSeeHtml('class="pk-modal-backdrop"');

    $component->call('selectProgram', 999999)
        ->assertSet('selectedProgramId', null)
        ->assertDontSeeHtml('class="pk-modal-backdrop"');
});

test('tombol WhatsApp disembunyikan bila nomor tidak valid', function (string $number) {
    $division = programsPageDivision();
    $program = programsPageProgram($division);

    Setting::put('whatsapp', $number);

    Livewire::test(Programs::class)
        ->call('selectProgram', $program->id)
        ->assertSee('Program Test')
        ->assertDontSee('Tanya via WhatsApp')
        ->assertDontSee('wa.me/', false);
})->with([
    'kosong'      => '',
    'placeholder' => '62000000000',
    'terlalu pendek' => '0812',
    'bukan 62'    => '1234567890',
]);

test('program dengan data opsional kosong tetap tampil dengan fallback', function () {
    $division = programsPageDivision([
        'icon'        => null,
        'leader_name' => null,
    ]);

    $program = programsPageProgram($division, [
        'title'       => 'Program Tanpa Detail',
        'description' => null,
        'schedule'    => null,
        'audience'    => null,
        'status'      => 'mendatang',
    ]);

    $component = Livewire::test(Programs::class)
        ->assertSee('Program Tanpa Detail')
        ->assertSee('Belum ada deskripsi.')
        ->assertSee('Pengurus HIPMI')
        ->assertDontSee('Target:')
        ->assertSeeHtml('d="M4 19h16"')
        ->call('selectProgram', $program->id)
        ->assertSee('Belum ada deskripsi.')
        ->assertSee('Pengurus HIPMI')
        ->assertDontSee('Target:');

    $component->set('viewMode', 'timeline')
        ->assertSee('Target: Umum')
        ->assertSee('PIC: Pengurus HIPMI');
});
