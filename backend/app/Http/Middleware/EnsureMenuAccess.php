<?php

namespace App\Http\Middleware;

use App\Support\MenuCatalog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMenuAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $menus = MenuCatalog::menusForPath($request->path() === 'api' ? '' : substr($request->path(), 4));

        if (! $user || ! $user->canAccessAny($menus)) {
            return response()->json(['message' => 'Anda tidak punya akses ke menu ini.'], 403);
        }

        return $next($request);
    }
}
