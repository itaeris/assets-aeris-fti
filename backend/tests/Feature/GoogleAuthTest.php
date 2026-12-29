<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_redirect_sends_the_browser_to_google(): void
    {
        $response = $this->get('/api/auth/google/redirect');

        $response->assertRedirect();
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $response->headers->get('Location'));
        $this->assertStringContainsString('client_id=google-client-id', $response->headers->get('Location'));
    }

    public function test_google_url_returns_the_google_authorization_address(): void
    {
        $url = $this->getJson('/api/auth/google/url')
            ->assertOk()
            ->json('url');

        $this->assertIsString($url);
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $url);
    }

    public function test_google_callback_logs_in_a_registered_user(): void
    {
        $user = User::factory()->create([
            'email' => 'dwiki@aerisbeaute.com',
        ]);
        Cache::put('google-oauth-state:valid-state', true, now()->addMinutes(10));

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'google-access-token'], 200),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'email' => 'dwiki@aerisbeaute.com',
                'email_verified' => true,
                'name' => 'Dwiki Arlian Maulana',
            ], 200),
        ]);

        $callback = $this->get('/api/auth/google/callback?code=google-code&state=valid-state');

        $callback->assertRedirect();
        parse_str((string) parse_url((string) $callback->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertNotEmpty($query['google'] ?? null);

        $this->postJson('/api/auth/google/exchange', ['code' => $query['google']])
            ->assertOk()
            ->assertJsonPath('user.email', 'dwiki@aerisbeaute.com')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonStructure(['token', 'user']);
    }

    public function test_google_callback_rejects_an_unregistered_email(): void
    {
        Cache::put('google-oauth-state:valid-state', true, now()->addMinutes(10));

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'google-access-token'], 200),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'email' => 'unknown@aerisbeaute.com',
                'email_verified' => true,
            ], 200),
        ]);

        $this->get('/api/auth/google/callback?code=google-code&state=valid-state')
            ->assertRedirect('http://localhost:3000/login?google_error='.urlencode('Email Google ini belum terdaftar di Space Asset.'));

        $this->assertDatabaseMissing('users', [
            'email' => 'unknown@aerisbeaute.com',
        ]);
        $this->assertSame(0, User::query()->count());
    }

    public function test_google_callback_rejects_an_inactive_registered_user(): void
    {
        User::factory()->create([
            'email' => 'jessica@aerisbeaute.com',
            'is_active' => false,
        ]);
        Cache::put('google-oauth-state:valid-state', true, now()->addMinutes(10));

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'google-access-token'], 200),
            'https://www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'email' => 'jessica@aerisbeaute.com',
                'email_verified' => true,
            ], 200),
        ]);

        $this->get('/api/auth/google/callback?code=google-code&state=valid-state')
            ->assertRedirect('http://localhost:3000/login?google_error='.urlencode('Akun ini tidak aktif.'));
    }

    public function test_google_callback_rejects_an_invalid_state(): void
    {
        $this->get('/api/auth/google/callback?code=google-code&state=missing-state')
            ->assertRedirect('http://localhost:3000/login?google_error='.urlencode('Sesi masuk Google tidak valid. Coba lagi.'));
    }

    public function test_google_exchange_rejects_an_expired_code(): void
    {
        $this->postJson('/api/auth/google/exchange', ['code' => 'expired-code'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code.0', 'Kode masuk Google sudah tidak berlaku.');
    }
}
