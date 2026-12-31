<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminIdleTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user) {
            return $next($request);
        }

        if (! $this->isAdminRequest($request)) {
            return $next($request);
        }

        $timeout = (int) config('hipmi.admin_idle_timeout', 30);

        if ($timeout <= 0) {
            return $next($request);
        }

        $lastActivity = $request->session()->get('admin_last_activity');

        if ($lastActivity === null) {
            $request->session()->put('admin_last_activity', time());

            return $next($request);
        }

        if (time() - (int) $lastActivity > $timeout * 60) {
            AuditLog::record('LOGOUT', 'AUTH', 'sesi berakhir karena tidak aktif', $user);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')
                ->with('status', 'Sesi Anda berakhir karena tidak aktif. Silakan masuk kembali.');
        }

        $request->session()->put('admin_last_activity', time());

        return $next($request);
    }

    private function isAdminRequest(Request $request): bool
    {
        $routeName = (string) $request->route()?->getName();

        if (str_starts_with($routeName, 'admin.')) {
            return ! in_array($routeName, ['admin.login', 'admin.logout'], true);
        }

        // Aksi Livewire di panel admin memakai route livewire.update.
        if (str($routeName)->endsWith('livewire.update')) {
            $components = collect($request->input('components', []));

            return $components->isNotEmpty()
                && $components->every(
                    fn ($component) => str_starts_with(
                        (string) data_get(json_decode($component['snapshot'] ?? '', true), 'memo.name'),
                        'admin.'
                    )
                );
        }

        return false;
    }
}
