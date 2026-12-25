<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMenuAccess
{
    public function handle(Request $request, Closure $next, string ...$menus): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        if ($user->isAdmin()) {
            return $next($request);
        }

        foreach ($menus as $menuKey) {
            if ($user->hasMenuAccess($menuKey)) {
                return $next($request);
            }
        }

        if ($request->routeIs('dashboard')) {
            $fallbackRoute = $user->preferredHomeRouteName();
            if ($fallbackRoute && $fallbackRoute !== 'dashboard') {
                return redirect()->route($fallbackRoute);
            }
        }

        abort(403, 'Akun Anda tidak memiliki akses ke fitur ini.');
    }
}
