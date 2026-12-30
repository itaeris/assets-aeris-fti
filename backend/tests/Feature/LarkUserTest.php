<?php

namespace Tests\Feature;

use App\Models\LarkUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LarkUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_401_when_no_token_is_provided(): void
    {
        $this->getJson('/api/lark/users')
            ->assertUnauthorized();
    }

    public function test_returns_lark_user_names_and_emails(): void
    {
        $this->actingAsAdmin();
        $this->fakeDirectory();

        $this->getJson('/api/lark/users')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Dwiki Arlian Maulana')
            ->assertJsonPath('data.0.email', 'dwiki@aerisbeaute.com')
            ->assertJsonPath('data.1.name', 'Nahda Rizkia')
            ->assertJsonPath('data.1.email', 'nahda@aerisbeaute.com');

        $this->assertDatabaseHas('lark_users', [
            'open_id' => 'ou_dwiki',
            'email' => 'dwiki@aerisbeaute.com',
        ]);
    }

    public function test_returns_stored_users_without_calling_lark(): void
    {
        $this->actingAsAdmin();
        LarkUser::factory()->create([
            'open_id' => 'ou_adinda',
            'name' => 'Adinda',
            'email' => 'adinda.alh@gmail.com',
            'synced_at' => now(),
        ]);
        Http::preventStrayRequests();
        Http::fake();

        $this->getJson('/api/lark/users')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Adinda')
            ->assertJsonPath('data.0.email', 'adinda.alh@gmail.com');
    }

    public function test_returns_stored_users_when_lark_directory_is_unavailable(): void
    {
        $this->actingAsAdmin();
        LarkUser::factory()->create([
            'name' => 'Adinda',
            'email' => 'adinda.alh@gmail.com',
            'synced_at' => now()->subHour(),
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'open.larksuite.com/*' => Http::response(['code' => 999, 'msg' => 'error'], 500),
        ]);

        $this->getJson('/api/lark/users')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Adinda');
    }

    public function test_returns_503_when_lark_directory_is_unavailable(): void
    {
        $this->actingAsAdmin();
        Http::preventStrayRequests();
        Http::fake([
            'open.larksuite.com/*' => Http::response(['code' => 999, 'msg' => 'error'], 500),
        ]);

        $this->getJson('/api/lark/users')
            ->assertStatus(503)
            ->assertJsonPath('message', 'Data user Lark sedang tidak tersedia.');
    }

    public function test_sync_command_stores_lark_users(): void
    {
        $this->fakeDirectory();

        $this->artisan('lark:sync-users')
            ->assertSuccessful();

        $this->assertDatabaseCount('lark_users', 2);
        $this->assertDatabaseHas('lark_users', [
            'open_id' => 'ou_nahda',
            'name' => 'Nahda Rizkia',
        ]);
    }

    private function fakeDirectory(): void
    {
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            $url = $request->url();

            if (str_contains($url, '/open-apis/auth/v3/tenant_access_token/internal')) {
                return Http::response([
                    'code' => 0,
                    'msg' => 'ok',
                    'tenant_access_token' => 't-test',
                    'expire' => 7200,
                ]);
            }

            if (str_contains($url, '/open-apis/contact/v3/departments/0/children')) {
                return Http::response([
                    'code' => 0,
                    'data' => [
                        'items' => [
                            ['open_department_id' => 'od-it'],
                        ],
                        'has_more' => false,
                    ],
                ]);
            }

            if (str_contains($url, '/open-apis/contact/v3/users/find_by_department')) {
                parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
                $departmentId = $query['department_id'] ?? '';

                if ($departmentId === '0') {
                    return Http::response([
                        'code' => 0,
                        'data' => [
                            'items' => [
                                ['open_id' => 'ou_dwiki', 'name' => 'Dwiki Arlian Maulana', 'email' => 'dwiki@aerisbeaute.com'],
                                ['open_id' => 'ou_skip', 'name' => 'Tanpa Email'],
                            ],
                            'has_more' => false,
                        ],
                    ]);
                }

                return Http::response([
                    'code' => 0,
                    'data' => [
                        'items' => [
                            ['open_id' => 'ou_nahda', 'name' => 'Nahda Rizkia', 'enterprise_email' => 'nahda@aerisbeaute.com'],
                        ],
                        'has_more' => false,
                    ],
                ]);
            }

            return Http::response(['code' => 1, 'msg' => 'unexpected'], 500);
        });
    }
}
