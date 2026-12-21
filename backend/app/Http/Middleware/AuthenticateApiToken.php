<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! is_string($token) || $token === '') {
            return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
        }

        $access = ApiToken::query()
            ->with('user')
            ->where('token', hash('sha256', $token))
            ->first();

        $user = $access?->user;

        if (! $user || ! $user->is_active) {
            return response()->json(['message' => 'Sesi tidak valid. Silakan masuk lagi.'], 401);
        }

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
