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

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->must_change_password) {
            $routeName = $request->route()?->getName();

            if (! in_array($routeName, self::ALLOWED, true)) {
                return redirect()->route('admin.password');
            }
        }

        return $next($request);
    }
}
