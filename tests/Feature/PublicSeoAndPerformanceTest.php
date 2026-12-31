<?php

use App\Livewire\ReportBug;
use App\Models\Information;
use App\Models\Setting;
use App\Support\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function seoPngBytes(): string
{
    return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==');
}

test('setiap halaman publik memiliki title, description, canonical, OG, Twitter, dan JSON-LD yang unik', function () {
    $routes = ['home', 'about', 'divisions', 'team', 'programs', 'information', 'gallery', 'businesses', 'join', 'report-bug'];
    $titles = [];
    $descriptions = [];

    foreach ($routes as $route) {
        $html = $this->get(route($route))->assertOk()->getContent();

        preg_match('~<title>(.*?)</title>~s', $html, $titleMatch);
        preg_match('~<meta name="description" content="([^"]+)">~', $html, $descriptionMatch);

        expect($titleMatch)->not->toBeEmpty("Title hilang di {$route}")
            ->and($descriptionMatch)->not->toBeEmpty("Description hilang di {$route}");

        $title = html_entity_decode($titleMatch[1], ENT_QUOTES, 'UTF-8');
        $description = html_entity_decode($descriptionMatch[1], ENT_QUOTES, 'UTF-8');

        $titles[$route] = $title;
        $descriptions[$route] = $description;

        expect($html)->toContain('<link rel="canonical" href="'.route($route).'">')
            ->toContain('<meta property="og:title" content="')
            ->toContain('<meta property="og:description" content="')
            ->toContain('<meta property="og:url" content="'.route($route).'">')
            ->toContain('<meta property="og:image" content="'.asset('images/og-hipmi.png').'">')
            ->toContain('<meta name="twitter:card" content="summary_large_image">')
            ->toContain('<meta name="twitter:title" content="')
            ->toContain('<meta name="twitter:description" content="')
            ->toContain('<meta name="twitter:image" content="'.asset('images/og-hipmi.png').'">')
            ->toContain('application/ld+json')
            ->toContain('"@context":"https://schema.org"')
            ->toContain('"@type":"Organization"')
            ->toContain('"@type":"WebSite"');

        if ($route !== 'home') {
            expect($html)->toContain('"@type":"BreadcrumbList"');
        }

        if ($route === 'report-bug') {
            expect($html)->toContain('<meta name="robots" content="noindex, follow">');
        } else {
            expect($html)->toContain('<meta name="robots" content="index, follow">');
        }

        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $jsonLdMatch);
        expect($jsonLdMatch)->not->toBeEmpty();

        $jsonLd = json_decode($jsonLdMatch[1], true, 512, JSON_THROW_ON_ERROR);
        expect($jsonLd['@context'])->toBe('https://schema.org')
            ->and($jsonLd['@graph'])->toBeArray();
    }

    expect(array_unique($titles))->toHaveCount(count($routes))
        ->and(array_unique($descriptions))->toHaveCount(count($routes));
});

test('beranda memuat JSON-LD Organization dan WebSite tanpa breadcrumb', function () {
    $html = $this->get(route('home'))->assertOk()->getContent();

    preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $match);
    $data = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
    $types = array_column($data['@graph'], '@type');

    expect($types)->toContain('Organization')
        ->toContain('WebSite')
        ->toContain('WebPage')
        ->not->toContain('BreadcrumbList');
});

test('JSON-LD dan meta tetap aman saat data pengaturan berisi karakter berbahaya', function () {
    Setting::put('instagram', '"><script>alert(1)</script>');

    $html = $this->get(route('home'))->assertOk()->getContent();

    expect($html)->not->toContain('<script>alert(1)</script>');

    preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $match);
    $data = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);

    expect($data)->toBeArray()
        ->and($data['@graph'][0]['sameAs'][0] ?? null)->toContain('instagram.com');
});

test('sitemap.xml memuat seluruh halaman publik utama dan bukan area admin', function () {
    $response = $this->get('/sitemap.xml')->assertOk();
    $contentType = (string) $response->headers->get('Content-Type');

    expect($contentType)->toStartWith('application/xml');

    $xml = simplexml_load_string($response->getContent());
    expect($xml)->not->toBeFalse();

    $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    $locs = array_map('strval', $xml->xpath('//s:url/s:loc'));

    foreach (['home', 'about', 'divisions', 'team', 'programs', 'information', 'gallery', 'businesses', 'join'] as $route) {
        expect($locs)->toContain(route($route));
    }

    expect(implode(' ', $locs))->not->toContain('/admin')
        ->not->toContain('lapor-bug');
});

test('robots.txt melarang area admin dan menunjuk sitemap dinamis', function () {
    $response = $this->get('/robots.txt')->assertOk();

    expect((string) $response->headers->get('Content-Type'))->toStartWith('text/plain')
        ->and($response->getContent())->toContain('User-agent: *')
        ->toContain('Allow: /')
        ->toContain('Disallow: /admin')
        ->toContain('Sitemap: '.route('sitemap'))
        ->and(public_path('robots.txt'))->not->toBeFile();
});

test('halaman publik dan admin tidak lagi memuat stylesheet Google Fonts yang memblokir render', function () {
    $appHtml = $this->get(route('home'))->assertOk()->getContent();
    $adminHtml = $this->get(route('admin.login'))->assertOk()->getContent();

    foreach ([$appHtml, $adminHtml] as $html) {
        expect($html)->not->toContain('fonts.googleapis.com')
            ->not->toContain('fonts.gstatic.com')
            ->toContain('fonts/plus-jakarta-sans-latin.woff2')
            ->toContain('rel="preload"');
    }

    expect(public_path('fonts/plus-jakarta-sans-latin.woff2'))->toBeFile()
        ->and(public_path('fonts/jetbrains-mono-latin.woff2'))->toBeFile();
});

test('hero dan berita utama memakai dimensi eksplisit serta preload gambar hero', function () {
    Storage::fake('public');
    Storage::disk('public')->put('banners/contoh.png', seoPngBytes());

    Information::create([
        'title'    => 'Berita Utama',
        'category' => 'Pengumuman',
        'status'   => 'buka',
        'summary'  => 'Ringkasan berita utama.',
        'banner'   => 'banners/contoh.png',
    ]);

    $html = $this->get(route('home'))->assertOk()->getContent();

    expect($html)->toContain('<link rel="preload" href="'.asset('images/hipmi.webp').'" as="image"')
        ->toContain('src="'.asset('images/hipmi.webp').'" alt="" width="399" height="400"')
        ->toContain('src="'.asset('images/itb.webp').'" alt="" width="244" height="300"')
        ->toContain('data-lightbox="info"', false)
        ->toContain('width="1" height="1"')
        ->toContain('fetchpriority="high"');
});

test('Media dimensions membaca ukuran gambar lokal dan menolak path eksternal atau hilang', function () {
    Storage::fake('public');
    Storage::disk('public')->put('gallery/ukuran.png', seoPngBytes());

    expect(Media::dimensions('gallery/ukuran.png'))->toBe([1, 1])
        ->and(Media::dimensions('gallery/tidak-ada.png'))->toBeNull()
        ->and(Media::dimensions('https://example.test/gambar.png'))->toBeNull()
        ->and(Media::dimensions(''))->toBeNull();
});

test('gambar unggahan diperkecil, dikompresi, dan dikonversi ke webp saat GD tersedia', function () {
    if (! function_exists('imagecreatetruecolor') || ! function_exists('imagewebp')) {
        $this->markTestSkipped('Ekstensi GD/WebP tidak tersedia.');
    }

    Storage::fake('public');

    $image = imagecreatetruecolor(2000, 1000);
    imagefill($image, 0, 0, imagecolorallocate($image, 37, 99, 235));
    ob_start();
    imagepng($image);
    $bytes = ob_get_clean();
    imagedestroy($image);

    $path = Media::storeImage(UploadedFile::fake()->createWithContent('besar.png', $bytes), 'gallery', 1600, 82);

    expect($path)->toStartWith('gallery/')
        ->toEndWith('.webp');

    $saved = Storage::disk('public')->get($path);
    $info = getimagesizefromstring($saved);

    expect($info)->not->toBeFalse()
        ->and($info[0])->toBe(1600)
        ->and($info[1])->toBe(800)
        ->and($info['mime'])->toBe('image/webp');
});

test('screenshot lapor bug memakai pipeline optimasi gambar', function () {
    if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
        $this->markTestSkipped('Ekstensi GD/WebP tidak tersedia.');
    }

    Storage::fake('public');

    $image = imagecreatetruecolor(8, 8);
    imagefill($image, 0, 0, imagecolorallocate($image, 16, 185, 129));
    ob_start();
    imagepng($image);
    $bytes = ob_get_clean();
    imagedestroy($image);

    Livewire::test(ReportBug::class)
        ->set('reporter_name', 'Siti')
        ->set('title', 'Tampilan rusak')
        ->set('priority', 'rendah')
        ->set('description', 'Ada elemen yang menumpuk.')
        ->set('screenshot', UploadedFile::fake()->createWithContent('foto.png', $bytes))
        ->call('submit')
        ->assertHasNoErrors();

    $ticket = \App\Models\BugTicket::first();

    expect($ticket)->not->toBeNull()
        ->and($ticket->screenshot)->toStartWith('tickets/')
        ->and($ticket->screenshot)->toEndWith('.webp')
        ->and(Storage::disk('public')->exists($ticket->screenshot))->toBeTrue();
});
