<?php

use App\Livewire\ChatWidget;
use App\Models\Business;
use App\Models\Division;
use App\Models\Information;
use App\Models\Program;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
use App\Services\Chatbot\HipmiContextBuilder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

beforeEach(function () {
    Cache::forget(HipmiContextBuilder::CACHE_KEY);
    RateLimiter::clear('chatbot:127.0.0.1');
    config()->set('services.chatbot.provider', 'gemini');
    config()->set('services.chatbot.api_key', 'test-gemini-key');
    config()->set('services.chatbot.model', 'gemini-3.5-flash-lite');
    config()->set('services.chatbot.rate_limit_per_minute', 15);
});

test('widget chatbot ter-render di halaman publik', function () {
    $this->get('/')
        ->assertOk()
        ->assertSeeLivewire(ChatWidget::class)
        ->assertSee('Tanya HIPMI');
});

test('mengirim pesan memanggil Gemini API dengan konteks data publik database', function () {
    $division = Division::create([
        'numeral' => 'I',
        'name' => 'Kaderisasi & Keanggotaan',
        'short_name' => 'Kaderisasi',
        'color' => '#2563EB',
        'focus' => 'Pengembangan kader wirausaha muda',
        'learning' => 'Leadership dan networking',
        'leader_name' => 'Budi Santoso',
        'sort_order' => 1,
    ]);

    Program::create([
        'division_id' => $division->id,
        'title' => 'Sekolah Bisnis Mahasiswa',
        'description' => 'Pelatihan intensif membangun bisnis dari nol.',
        'schedule' => 'Mei 2026',
        'audience' => 'Mahasiswa PalComTech',
        'status' => 'berjalan',
        'sort_order' => 1,
    ]);

    Business::create([
        'name' => 'Kopi Kampus Nusantara',
        'category' => 'F&B',
        'color' => '#10B981',
        'founder' => 'Siti Aminah',
        'description' => 'Kedai kopi mahasiswa.',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    Information::create([
        'title' => 'Open Recruitment Pengurus Baru',
        'category' => 'Open Recruitment',
        'date_label' => '1-15 Juni 2026',
        'status' => 'buka',
        'summary' => 'Pendaftaran terbuka untuk seluruh mahasiswa.',
        'is_hidden' => false,
    ]);

    Setting::put('whatsapp', '6281234567890');

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'Program yang sedang berjalan adalah Sekolah Bisnis Mahasiswa pada Mei 2026.'],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    Livewire::test(ChatWidget::class)
        ->call('toggle')
        ->assertSet('isOpen', true)
        ->set('input', 'Apa program kerja yang sedang berjalan?')
        ->call('sendMessage')
        ->assertHasNoErrors()
        ->assertSet('input', '')
        ->assertSee('Program yang sedang berjalan adalah Sekolah Bisnis Mahasiswa pada Mei 2026.');

    Http::assertSent(function ($request) {
        $systemText = $request['systemInstruction']['parts'][0]['text'] ?? '';

        return $request->hasHeader('x-goog-api-key', 'test-gemini-key')
            && str_contains($systemText, 'Sekolah Bisnis Mahasiswa')
            && str_contains($systemText, 'Kaderisasi & Keanggotaan')
            && str_contains($systemText, 'Kopi Kampus Nusantara')
            && str_contains($systemText, 'Open Recruitment Pengurus Baru')
            && str_contains($systemText, '6281234567890');
    });
});

test('konteks chatbot tidak pernah menyertakan data sensitif user atau pendaftar', function () {
    User::factory()->create([
        'name' => 'Admin Rahasia',
        'username' => 'superadmin_rahasia',
    ]);

    Registration::create([
        'name' => 'Pendaftar Privat',
        'whatsapp' => '089999888777',
        'study_program' => 'Informatika',
        'year' => '2026',
        'nim' => '99887766',
        'status' => 'baru',
    ]);

    $context = app(HipmiContextBuilder::class)->build();

    expect($context)
        ->not->toContain('superadmin_rahasia')
        ->not->toContain('Pendaftar Privat')
        ->not->toContain('99887766')
        ->not->toContain('089999888777');
});

test('validasi menolak pesan kosong dan pesan lebih dari 500 karakter', function () {
    Http::fake();

    Livewire::test(ChatWidget::class)
        ->set('input', '   ')
        ->call('sendMessage')
        ->assertHasErrors('input');

    Livewire::test(ChatWidget::class)
        ->set('input', str_repeat('a', 501))
        ->call('sendMessage')
        ->assertHasErrors('input');

    Http::assertNothingSent();
});

test('rate limiter membatasi pesan berlebih tanpa error', function () {
    config()->set('services.chatbot.rate_limit_per_minute', 2);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                ['content' => ['parts' => [['text' => 'Jawaban AI']]]],
            ],
        ], 200),
    ]);

    $component = Livewire::test(ChatWidget::class);

    $component->set('input', 'Pertanyaan 1')->call('sendMessage')->assertHasNoErrors();
    $component->set('input', 'Pertanyaan 2')->call('sendMessage')->assertHasNoErrors();
    $component->set('input', 'Pertanyaan 3')->call('sendMessage')->assertHasErrors('input');
});

test('kegagalan API dan API key kosong ditangani secara aman', function () {
    config()->set('services.chatbot.api_key', '');

    Livewire::test(ChatWidget::class)
        ->call('toggle')
        ->set('input', 'Halo')
        ->call('sendMessage')
        ->assertHasNoErrors()
        ->assertSee('belum dikonfigurasi oleh admin');

    config()->set('services.chatbot.api_key', 'test-gemini-key');
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(['error' => 'Server error'], 500),
    ]);

    Livewire::test(ChatWidget::class)
        ->call('toggle')
        ->set('input', 'Halo lagi')
        ->call('sendMessage')
        ->assertHasNoErrors()
        ->assertSee('Coba ajukan dengan kalimat lain');
});

test('format markdown tebal dari chatbot dirender aman tanpa merusak teks', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [[
                            'text' => "Halo! Selamat datang di Asisten Virtual **HIPMI PT PalComTech**.\n<script>alert(1)</script>",
                        ]],
                    ],
                ],
            ],
        ], 200),
    ]);

    $html = Livewire::test(ChatWidget::class)
        ->call('toggle')
        ->set('input', 'Halo')
        ->call('sendMessage')
        ->assertHasNoErrors()
        ->html();

    expect($html)
        ->toContain('<strong>HIPMI PT PalComTech</strong>')
        ->not->toContain('**HIPMI PT PalComTech**')
        ->not->toContain('<script>alert(1)</script>')
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;');
});

test('instruksi guardrail dari agent.md dan temperature 0.2 dikirim ke Gemini API', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'Maaf, saya hanya membantu pertanyaan seputar HIPMI PT PalComTech.'],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    Livewire::test(ChatWidget::class)
        ->call('toggle')
        ->set('input', 'Buatkan kode Python sorting')
        ->call('sendMessage')
        ->assertHasNoErrors()
        ->assertSee('Maaf, saya hanya membantu pertanyaan seputar HIPMI PT PalComTech.');

    Http::assertSent(function ($request) {
        $systemText = $request['systemInstruction']['parts'][0]['text'] ?? '';
        $temperature = $request['generationConfig']['temperature'] ?? null;

        return str_contains($systemText, 'Panduan Asisten Virtual HIPMI PT PalComTech')
            && str_contains($systemText, 'Batasan Ketat')
            && $temperature === 0.2;
    });
});
