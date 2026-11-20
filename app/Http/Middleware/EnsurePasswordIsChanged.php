<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    /**
     * Route yang tetap boleh diakses meski belum ganti password.
     */
    private const ALLOWED = ['admin.password', 'admin.logout'];

    private const PASSWORD_COMPONENT = 'admin.change-password';

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->must_change_password) {
            $routeName = $request->route()?->getName();
            $components = collect($request->input('components', []));

            // Livewire mengirim aksi form lewat /livewire/update. Izinkan hanya
            // snapshot komponen ganti sandi agar save() bisa dijalankan.
            if (str($routeName)->endsWith('livewire.update')
                && $components->isNotEmpty()
                && $components->every(
                    fn ($component) => data_get(
                        json_decode($component['snapshot'] ?? '', true),
                        'memo.name'
                    ) === self::PASSWORD_COMPONENT
                )) {
                return $next($request);
            }

            if (! in_array($routeName, self::ALLOWED, true)) {
                return redirect()->route('admin.password');
            }
        }

        return $next($request);
    }
}
