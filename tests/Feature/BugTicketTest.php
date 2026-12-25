<?php

use App\Livewire\Admin\Tickets;
use App\Livewire\ReportBug;
use App\Models\AuditLog;
use App\Models\BugTicket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function bugTicketUser(string $role = 'super_admin'): User
{
    return User::factory()->create([
        'role'                 => $role,
        'is_active'            => true,
        'must_change_password' => false,
    ]);
}

function bugTicketPng(string $name = 'bukti.png'): UploadedFile
{
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==');

    return UploadedFile::fake()->createWithContent($name, $png);
}

function bugTicketRecord(array $overrides = []): BugTicket
{
    return BugTicket::createWithCode(array_merge([
        'reporter_name'    => 'Pelapor',
        'reporter_contact' => '08123456789',
        'title'            => 'Kendala tampilan',
        'page_url'         => '/program-kerja',
        'priority'         => 'sedang',
        'description'      => 'Halaman tidak dapat dibuka.',
        'screenshot'       => null,
        'status'           => 'baru',
    ], $overrides));
}

function fillBugReport($component, array $overrides = [])
{
    return $component
        ->set('reporter_name', $overrides['reporter_name'] ?? 'Budi')
        ->set('reporter_contact', $overrides['reporter_contact'] ?? '08123456789')
        ->set('title', $overrides['title'] ?? 'Tombol daftar tidak merespons')
        ->set('page_url', $overrides['page_url'] ?? '/bergabung')
        ->set('priority', $overrides['priority'] ?? 'tinggi')
        ->set('description', $overrides['description'] ?? 'Saat menekan tombol kirim, tidak ada respons.');
}

beforeEach(function () {
    Storage::fake('public');
});

test('halaman lapor bug dapat dibuka pengunjung dan tertaut di footer', function () {
    $this->get(route('report-bug'))
        ->assertOk()
        ->assertSee('Kirim Laporan Bug')
        ->assertSee(route('report-bug'));
});

test('pengunjung dapat mengirim laporan bug tanpa screenshot', function () {
    $component = Livewire::test(ReportBug::class)
        ->set('reporter_name', 'Budi')
        ->set('title', 'Tombol daftar tidak merespons')
        ->set('priority', 'sedang')
        ->set('description', 'Saat menekan tombol kirim tidak ada respons.')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('submitted', true)
        ->assertSet('ticketCode', 'BUG-001');

    expect(BugTicket::count())->toBe(1)
        ->and(AuditLog::count())->toBe(0);

    $ticket = BugTicket::first();

    expect($ticket->ticket_code)->toBe('BUG-001')
        ->and($ticket->status)->toBe('baru')
        ->and($ticket->priority)->toBe('sedang')
        ->and($ticket->screenshot)->toBeNull()
        ->and($ticket->reporter_contact)->toBeNull()
        ->and($ticket->page_url)->toBeNull();

    fillBugReport($component->call('resetForm'), ['title' => 'Kendala kedua'])
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('ticketCode', 'BUG-002');
});

test('laporan bug dengan screenshot disimpan di disk publik', function () {
    Livewire::test(ReportBug::class)
        ->set('reporter_name', 'Siti')
        ->set('title', 'Foto profil tidak tampil')
        ->set('priority', 'rendah')
        ->set('description', 'Foto profil pengurus kosong.')
        ->set('screenshot', bugTicketPng('foto.png'))
        ->call('submit')
        ->assertHasNoErrors();

    $ticket = BugTicket::first();

    expect($ticket)->not->toBeNull()
        ->and($ticket->screenshot)->toStartWith('tickets/')
        ->and(Storage::disk('public')->exists($ticket->screenshot))->toBeTrue()
        ->and($ticket->priority)->toBe('rendah');
});

test('validasi laporan bug menolak isian tidak valid', function () {
    Livewire::test(ReportBug::class)
        ->set('reporter_name', str_repeat('a', 81))
        ->set('title', '')
        ->set('page_url', str_repeat('x', 121))
        ->set('priority', 'ekstrem')
        ->set('description', str_repeat('b', 1501))
        ->set('screenshot', UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'))
        ->call('submit')
        ->assertHasErrors([
            'reporter_name', 'title', 'page_url', 'priority', 'description', 'screenshot',
        ]);

    expect(BugTicket::count())->toBe(0);
});

test('percobaan gagal tidak menghabiskan kuota lapor bug dan submit keempat diblokir', function () {
    $form = fn () => Livewire::test(ReportBug::class);

    for ($i = 0; $i < 3; $i++) {
        $form()->set('reporter_name', '')->call('submit')->assertHasErrors('reporter_name');
    }

    expect(RateLimiter::attempts('report-bug:'.request()->ip()))->toBe(0);

    for ($i = 1; $i <= 3; $i++) {
        fillBugReport($form(), ['title' => 'Laporan '.$i])
            ->call('submit')
            ->assertHasNoErrors();
    }

    expect(BugTicket::count())->toBe(3)
        ->and(RateLimiter::attempts('report-bug:'.request()->ip()))->toBe(3);

    fillBugReport($form(), ['title' => 'Laporan keempat'])
        ->call('submit')
        ->assertHasErrors('reporter_name');

    expect(BugTicket::count())->toBe(3)
        ->and(BugTicket::where('title', 'Laporan keempat')->exists())->toBeFalse();
});

test('hanya super admin dan admin operasional yang dapat mengakses tiket bug', function (string $role) {
    $this->actingAs(bugTicketUser($role))
        ->get(route('admin.tickets'))
        ->assertOk();

    Livewire::actingAs(bugTicketUser($role))
        ->test(Tickets::class)
        ->assertOk();
})->with(['super_admin', 'admin_operasional']);

test('admin media dan admin umkm ditolak dari tiket bug', function (string $role) {
    $this->actingAs(bugTicketUser($role))
        ->get(route('admin.tickets'))
        ->assertForbidden();

    $this->actingAs(bugTicketUser($role))
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertDontSee('Tiket Bug');
})->with(['admin_media', 'admin_umkm']);

test('menu tiket bug tampil untuk super admin dan admin operasional', function (string $role) {
    $this->actingAs(bugTicketUser($role))
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertSee('Tiket Bug');
})->with(['super_admin', 'admin_operasional']);

test('komponen tiket menolak aksi setelah akses dicabut', function () {
    $admin = bugTicketUser();
    $ticket = bugTicketRecord();
    $component = Livewire::actingAs($admin)->test(Tickets::class);

    $admin->update(['role' => 'admin_media']);

    $component->call('open', $ticket->id)->assertStatus(403);
});

test('admin memperbarui status dan catatan tiket lalu mencatat audit', function () {
    $admin = bugTicketUser('admin_operasional');
    $ticket = bugTicketRecord();

    Livewire::actingAs($admin)
        ->test(Tickets::class)
        ->call('open', $ticket->id)
        ->assertSet('status', 'baru')
        ->set('status', 'diproses')
        ->set('admin_note', 'Sedang dicek oleh tim media.')
        ->call('update')
        ->assertHasNoErrors();

    $ticket->refresh();

    expect($ticket->status)->toBe('diproses')
        ->and($ticket->admin_note)->toBe('Sedang dicek oleh tim media.');

    $log = AuditLog::where('action', 'UPDATE')->where('module', 'TIKET')->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->description)->toContain($ticket->ticket_code)
        ->and($log->description)->toContain('baru -> diproses');
});

test('admin menghapus tiket beserta screenshot dan mencatat audit', function () {
    $admin = bugTicketUser();
    Storage::disk('public')->put('tickets/bug.png', 'gambar');

    $ticket = bugTicketRecord(['screenshot' => 'tickets/bug.png']);
    $code = $ticket->ticket_code;

    Livewire::actingAs($admin)
        ->test(Tickets::class)
        ->call('delete', $ticket->id)
        ->assertHasNoErrors();

    expect(BugTicket::find($ticket->id))->toBeNull()
        ->and(Storage::disk('public')->exists('tickets/bug.png'))->toBeFalse();

    $log = AuditLog::where('action', 'DELETE')->where('module', 'TIKET')->first();

    expect($log)->not->toBeNull()
        ->and($log->description)->toContain($code);
});

test('admin dapat mencari dan memfilter tiket berdasarkan status serta prioritas', function () {
    bugTicketRecord(['title' => 'Kopi error', 'status' => 'baru', 'priority' => 'tinggi']);
    bugTicketRecord(['title' => 'Galeri rusak', 'status' => 'diproses', 'priority' => 'rendah']);

    Livewire::actingAs(bugTicketUser())
        ->test(Tickets::class)
        ->assertSee('Kopi error')
        ->assertSee('Galeri rusak')
        ->set('search', 'Kopi')
        ->assertSee('Kopi error')
        ->assertDontSee('Galeri rusak')
        ->set('search', '')
        ->set('statusFilter', 'diproses')
        ->assertSee('Galeri rusak')
        ->assertDontSee('Kopi error')
        ->set('statusFilter', 'semua')
        ->set('priorityFilter', 'tinggi')
        ->assertSee('Kopi error')
        ->assertDontSee('Galeri rusak');
});

test('daftar tiket admin dipaginasi dan filter bertahan saat pindah halaman', function () {
    for ($i = 1; $i <= 26; $i++) {
        bugTicketRecord(['title' => 'Laporan '.$i]);
    }

    $component = Livewire::actingAs(bugTicketUser())->test(Tickets::class);

    $tickets = $component->viewData('tickets');

    expect($tickets->perPage())->toBe(20)
        ->and($tickets->total())->toBe(26)
        ->and($tickets->count())->toBe(20);

    $component->set('search', 'Laporan')
        ->call('gotoPage', 2)
        ->assertSet('search', 'Laporan')
        ->assertSee('Laporan 1')
        ->assertDontSee('Laporan 26');
});
