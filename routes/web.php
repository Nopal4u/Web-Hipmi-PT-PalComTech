<?php

use App\Livewire\About;
use App\Livewire\Admin\Accounts;
use App\Livewire\Admin\Audit;
use App\Livewire\Admin\Businesses as AdminBusinesses;
use App\Livewire\Admin\ChangePassword;
use App\Livewire\Admin\Gallery as AdminGallery;
use App\Livewire\Admin\Info;
use App\Livewire\Admin\Login;
use App\Livewire\Admin\Overview;
use App\Livewire\Admin\Programs as AdminPrograms;
use App\Livewire\Admin\Registrations;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Submissions;
use App\Livewire\Admin\Team as AdminTeam;
use App\Livewire\Admin\Tickets;
use App\Livewire\Businesses;
use App\Livewire\Divisions;
use App\Livewire\Gallery;
use App\Livewire\Home;
use App\Livewire\InformationPage;
use App\Livewire\Join;
use App\Livewire\Programs;
use App\Livewire\ReportBug;
use App\Livewire\Team;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik
|--------------------------------------------------------------------------
*/

Route::get('/', Home::class)->name('home');
Route::get('/tentang', About::class)->name('about');
Route::get('/bidang', Divisions::class)->name('divisions');
Route::get('/struktur', Team::class)->name('team');
Route::get('/program-kerja', Programs::class)->name('programs');
Route::get('/informasi', InformationPage::class)->name('information');
Route::get('/galeri', Gallery::class)->name('gallery');
Route::get('/bisnis-umkm', Businesses::class)->name('businesses');
Route::get('/bergabung', Join::class)->name('join');
Route::get('/lapor-bug', ReportBug::class)->name('report-bug');

// SEO: robots dan sitemap dibuat dinamis agar URL mengikuti APP_URL/domain aktif.
Route::get('/robots.txt', function () {
    $lines = [
        'User-agent: *',
        'Allow: /',
        'Disallow: /admin',
        'Disallow: /login',
        'Sitemap: '.route('sitemap'),
    ];

    return response(implode("\n", $lines)."\n", 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
})->name('robots');

Route::get('/sitemap.xml', function () {
    $pages = [
        ['name' => 'home', 'changefreq' => 'weekly', 'priority' => '1.0'],
        ['name' => 'about', 'changefreq' => 'monthly', 'priority' => '0.8'],
        ['name' => 'divisions', 'changefreq' => 'monthly', 'priority' => '0.7'],
        ['name' => 'team', 'changefreq' => 'monthly', 'priority' => '0.6'],
        ['name' => 'programs', 'changefreq' => 'weekly', 'priority' => '0.8'],
        ['name' => 'information', 'changefreq' => 'daily', 'priority' => '0.9'],
        ['name' => 'gallery', 'changefreq' => 'weekly', 'priority' => '0.7'],
        ['name' => 'businesses', 'changefreq' => 'weekly', 'priority' => '0.8'],
        ['name' => 'join', 'changefreq' => 'monthly', 'priority' => '0.8'],
    ];

    $urls = array_map(fn (array $page) => [
        'loc'        => route($page['name']),
        'changefreq' => $page['changefreq'],
        'priority'   => $page['priority'],
    ], $pages);

    return response()->view('sitemap', ['urls' => $urls], 200, [
        'Content-Type' => 'application/xml; charset=UTF-8',
    ]);
})->name('sitemap');

/*
|--------------------------------------------------------------------------
| Autentikasi panel admin
|--------------------------------------------------------------------------
*/

// Middleware `auth` membutuhkan route bernama "login".
Route::redirect('/login', '/admin/login')->name('login');

Route::get('/admin/login', Login::class)->name('admin.login');

Route::post('/admin/logout', function () {
    AuditLog::record('LOGOUT', 'AUTH', 'keluar dari panel admin', Auth::user());
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('admin.login');
})->middleware('auth')->name('admin.logout');

/*
|--------------------------------------------------------------------------
| Panel admin (butuh login)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'auth.session'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Overview::class)->name('overview');
    Route::get('/informasi', Info::class)->name('info');
    Route::get('/program-kerja', AdminPrograms::class)->name('programs');
    Route::get('/galeri', AdminGallery::class)->name('gallery');
    Route::get('/bisnis-umkm', AdminBusinesses::class)->name('businesses');
    Route::get('/pengajuan', Submissions::class)->name('submissions');
    Route::get('/pendaftaran', Registrations::class)->name('registrations');
    Route::get('/tiket', Tickets::class)->name('tickets');
    Route::get('/struktur', AdminTeam::class)->name('team');
    Route::get('/akun', Accounts::class)->name('accounts');
    Route::get('/audit', Audit::class)->name('audit');
    Route::get('/pengaturan', Settings::class)->name('settings');
    Route::get('/ganti-sandi', ChangePassword::class)->name('password');
});
