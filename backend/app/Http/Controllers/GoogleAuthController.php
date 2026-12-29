<?php

namespace App\Http\Controllers;

use App\Services\GoogleAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class GoogleAuthController extends Controller
{
    public function redirect(GoogleAuthService $google): RedirectResponse
    {
        if (! $google->configured()) {
            return redirect()->away($this->loginUrl([
                'google_error' => 'Masuk dengan Google belum dikonfigurasi.',
            ]));
        }

        return redirect()->away($google->authorizationUrl());
    }

    public function url(GoogleAuthService $google)
    {
        if (! $google->configured()) {
            return response()->json([
                'message' => 'Masuk dengan Google belum dikonfigurasi.',
            ], 503);
        }

        return response()->json([
            'url' => $google->authorizationUrl(),
        ]);
    }

    public function callback(Request $request, GoogleAuthService $google): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->away($this->loginUrl([
                'google_error' => 'Masuk dengan Google dibatalkan.',
            ]));
        }

        try {
            $user = $google->userFromCallback(
                (string) $request->query('code', ''),
                (string) $request->query('state', ''),
            );
        } catch (ValidationException $exception) {
            return redirect()->away($this->loginUrl([
                'google_error' => collect($exception->errors())->flatten()->first() ?: 'Gagal masuk dengan Google.',
            ]));
        }

        return redirect()->away($this->loginUrl([
            'google' => $google->issueLoginCode($user),
        ]));
    }

    public function exchange(Request $request, GoogleAuthService $google)
    {
        $data = $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = $google->consumeLoginCode($data['code']);

        return response()->json([
            'token' => $user->issueApiToken(),
            'user' => $user->toAccessArray(),
        ]);
    }

    /**
     * @param  array<string, string>  $query
     */
    private function loginUrl(array $query = []): string
    {
        $base = rtrim((string) config('app.frontend_url'), '/').'/login';

        return $query === [] ? $base : $base.'?'.http_build_query($query);
    }
}
