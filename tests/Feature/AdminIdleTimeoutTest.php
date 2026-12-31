<?php

use App\Livewire\Admin\Login;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    request()->setLaravelSession(app('session')->driver());
});

function idleAdminUser(string $username = 'admin-idle-test'): User
{
    return User::factory()->create([
        'username'             => $username,
        'password'             => Hash::make('sandi-benar-rahasia'),
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
}

test('login admin tidak memakai fitur ingat saya', function () {
    $user = idleAdminUser();

    $component = new Login();
    $component->username = $user->username;
    $component->password = 'sandi-benar-rahasia';
    $component->login();

    expect(property_exists($component, 'remember'))->toBeFalse()
        ->and(request()->session()->get('admin_last_activity'))->not->toBeNull();
});

test('admin yang idle melebihi batas dipaksa logout dan diarahkan ke login', function () {
    $user = idleAdminUser('admin-idle-expired');

    $this->actingAs($user)
        ->withSession(['admin_last_activity' => time() - (31 * 60)])
        ->get(route('admin.overview'))
        ->assertRedirect(route('admin.login'))
        ->assertSessionHas('status');

    $this->assertGuest();
    expect(AuditLog::where('action', 'LOGOUT')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('admin yang masih aktif tetap bisa mengakses panel dan timestamp diperbarui', function () {
    $user = idleAdminUser('admin-idle-active');
    $stale = time() - (10 * 60);

    $this->actingAs($user)
        ->withSession(['admin_last_activity' => $stale])
        ->get(route('admin.overview'))
        ->assertOk();

    $this->assertAuthenticatedAs($user);
    expect(session('admin_last_activity'))->toBeGreaterThan($stale);
});

test('middleware idle tidak mengganggu route publik', function () {
    $user = idleAdminUser('admin-idle-public');

    $this->actingAs($user)
        ->withSession(['admin_last_activity' => time() - (120 * 60)])
        ->get(route('home'))
        ->assertOk();

    $this->assertAuthenticatedAs($user);
});

test('layout admin dan login memuat penjaga tab admin', function () {
    $user = idleAdminUser('admin-tab-guard');

    $this->actingAs($user)
        ->withSession(['admin_last_activity' => time()])
        ->get(route('admin.overview'))
        ->assertOk()
        ->assertSee('hipmi_admin_tabs', false);

    auth()->logout();

    $this->get(route('admin.login'))
        ->assertOk()
        ->assertSee('hipmi_admin_tab', false);
});

test('batas idle bisa dinonaktifkan lewat konfigurasi', function () {
    config(['hipmi.admin_idle_timeout' => 0]);
    $user = idleAdminUser('admin-idle-disabled');

    $this->actingAs($user)
        ->withSession(['admin_last_activity' => time() - (120 * 60)])
        ->get(route('admin.overview'))
        ->assertOk();

    $this->assertAuthenticatedAs($user);
});
