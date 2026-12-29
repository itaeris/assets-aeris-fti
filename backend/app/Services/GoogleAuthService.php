<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GoogleAuthService
{
    public function configured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    public function authorizationUrl(): string
    {
        $state = Str::random(40);
        Cache::put($this->stateKey($state), true, now()->addMinutes(10));

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);
    }

    public function userFromCallback(string $code, string $state): User
    {
        if (! Cache::pull($this->stateKey($state))) {
            throw ValidationException::withMessages([
                'google' => 'Sesi masuk Google tidak valid. Coba lagi.',
            ]);
        }

        $token = Http::asForm()
            ->connectTimeout(3)
            ->timeout(10)
            ->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => config('services.google.redirect'),
                'grant_type' => 'authorization_code',
            ]);

        if (! $token->successful() || ! filled($token->json('access_token'))) {
            throw ValidationException::withMessages([
                'google' => 'Google menolak permintaan masuk.',
            ]);
        }

        $profile = Http::withToken((string) $token->json('access_token'))
            ->connectTimeout(3)
            ->timeout(10)
            ->get('https://www.googleapis.com/oauth2/v3/userinfo');

        $email = Str::lower(trim((string) $profile->json('email')));
        $verified = $profile->json('email_verified');

        if (! $profile->successful() || $email === '' || ! in_array($verified, [true, 'true', 1, '1'], true)) {
            throw ValidationException::withMessages([
                'google' => 'Email Google tidak bisa dipakai untuk masuk.',
            ]);
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'google' => 'Email Google ini belum terdaftar di Space Asset.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'google' => 'Akun ini tidak aktif.',
            ]);
        }

        return $user;
    }

    public function issueLoginCode(User $user): string
    {
        $code = Str::random(64);
        Cache::put($this->loginKey($code), $user->id, now()->addMinutes(2));

        return $code;
    }

    public function consumeLoginCode(string $code): User
    {
        $userId = Cache::pull($this->loginKey($code));
        $user = $userId ? User::query()->find($userId) : null;

        if (! $user || ! $user->is_active) {
            throw ValidationException::withMessages([
                'code' => 'Kode masuk Google sudah tidak berlaku.',
            ]);
        }

        return $user;
    }

    private function stateKey(string $state): string
    {
        return 'google-oauth-state:'.$state;
    }

    private function loginKey(string $code): string
    {
        return 'google-login:'.$code;
    }
}
