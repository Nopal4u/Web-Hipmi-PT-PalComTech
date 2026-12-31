<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin-guest')]
class Login extends Component
{
    public string $username = '';
    public string $password = '';

    public function mount(): void
    {
        if (Auth::check()) {
            $this->redirectRoute('admin.overview', navigate: true);
        }
    }

    public function login(): void
    {
        $this->validate([
            'username' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
        ], [], [
            'username' => 'username / email',
            'password' => 'kata sandi',
        ]);

        $key = 'admin-login:'.strtolower($this->username).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $user = User::query()
            ->where('username', $this->username)
            ->orWhere('email', $this->username)
            ->first();

        if (! $user || ! Auth::attempt(
            ['username' => $user->username, 'password' => $this->password]
        )) {
            RateLimiter::hit($key, 60);

            AuditLog::record(
                'LOGIN_FAILED',
                'AUTH',
                'gagal login: '.Str::limit($this->username, 100, '').' dari IP '.request()->ip()
            );

            throw ValidationException::withMessages([
                'username' => 'Username atau kata sandi tidak cocok.',
            ]);
        }

        if (! $user->is_active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'username' => 'Akun ini dinonaktifkan. Hubungi Super Admin.',
            ]);
        }

        RateLimiter::clear($key);
        request()->session()->regenerate();
        request()->session()->put('admin_last_activity', time());

        $user->forceFill(['last_login_at' => now()])->save();

        AuditLog::record('LOGIN', 'AUTH', 'masuk ke panel admin', $user);

        if ($user->must_change_password) {
            // Muat penuh agar penjaga tab di layout admin ikut berjalan.
            $this->redirectRoute('admin.password');

            return;
        }

        $this->redirectIntended(route('admin.overview'));
    }

    public function render()
    {
        return view('livewire.admin.login');
    }
}
