<?php

use App\Livewire\Admin\Login;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    request()->setLaravelSession(app('session')->driver());
});

function loginAuditUser(string $username = 'admin-audit-login'): User
{
    return User::factory()->create([
        'username'             => $username,
        'password'             => Hash::make('sandi-benar-rahasia'),
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
}

test('login gagal mencatat satu LOGIN_FAILED berisi username dan IP tanpa password', function () {
    $user = loginAuditUser();
    request()->server->set('REMOTE_ADDR', '203.0.113.9');

    $component = new Login();
    $component->username = $user->username;
    $component->password = 'sandi-salah-rahasia';

    expect(fn () => $component->login())->toThrow(ValidationException::class);

    $logs = AuditLog::where('action', 'LOGIN_FAILED')->get();

    expect($logs)->toHaveCount(1)
        ->and($logs->first()->module)->toBe('AUTH')
        ->and($logs->first()->description)->toContain($user->username)
        ->and($logs->first()->description)->toContain('203.0.113.9')
        ->and($logs->first()->description)->not->toContain('sandi-salah-rahasia')
        ->and(AuditLog::where('action', 'LOGIN')->exists())->toBeFalse();
});

test('username yang terlalu panjang dipotong menjadi 100 karakter pada LOGIN_FAILED', function () {
    $username = str_repeat('u', 120);
    loginAuditUser();

    Livewire::test(Login::class)
        ->set('username', $username)
        ->set('password', 'sandi-salah')
        ->call('login')
        ->assertHasErrors('username');

    $description = AuditLog::where('action', 'LOGIN_FAILED')->firstOrFail()->description;

    expect($description)->toContain(str_repeat('u', 100))
        ->and($description)->not->toContain(str_repeat('u', 101));
});

test('login berhasil tidak mencatat LOGIN_FAILED', function () {
    $user = loginAuditUser('admin-audit-sukses');

    $component = new Login();
    $component->username = $user->username;
    $component->password = 'sandi-benar-rahasia';
    $component->login();

    expect(AuditLog::where('action', 'LOGIN_FAILED')->exists())->toBeFalse()
        ->and(AuditLog::where('action', 'LOGIN')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('batas lima percobaan login gagal per menit tidak berubah', function () {
    $username = 'admin-audit-limit';
    $user = loginAuditUser($username);
    request()->server->set('REMOTE_ADDR', '198.51.100.7');

    foreach (range(1, 5) as $attempt) {
        Livewire::test(Login::class)
            ->set('username', $user->username)
            ->set('password', 'sandi-salah')
            ->call('login')
            ->assertHasErrors('username');
    }

    $key = 'admin-login:'.strtolower($username).'|'.request()->ip();

    expect(RateLimiter::tooManyAttempts($key, 5))->toBeTrue()
        ->and(RateLimiter::availableIn($key))->toBeGreaterThan(0);

    Livewire::test(Login::class)
        ->set('username', $user->username)
        ->set('password', 'sandi-salah')
        ->call('login')
        ->assertHasErrors('username');
});
