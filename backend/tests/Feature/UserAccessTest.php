<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_user_with_menu_permissions(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/users', [
            'name' => 'Siti Rahma',
            'email' => 'siti@asetit.local',
            'password' => 'password',
            'role' => 'user',
            'is_active' => true,
            'menu_permissions' => ['stock-laptop', 'part-stock'],
        ])
            ->assertCreated()
            ->assertJsonPath('email', 'siti@asetit.local')
            ->assertJsonPath('menu_permissions', ['stock-laptop', 'part-stock']);
    }

    public function test_part_history_user_can_list_assets_for_installation(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'menu_permissions' => ['part-history'],
        ]);
        $token = 'part-history-token';
        $user->apiTokens()->create(['token' => hash('sha256', $token)]);

        $this->withToken($token)
            ->getJson('/api/assets')
            ->assertOk();
    }

    public function test_user_without_menu_permission_is_forbidden(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'menu_permissions' => ['stock-laptop'],
        ]);
        $token = 'limited-token';
        $user->apiTokens()->create(['token' => hash('sha256', $token)]);

        $this->withToken($token)
            ->getJson('/api/subscriptions')
            ->assertForbidden();

        $this->withToken($token)
            ->getJson('/api/stock-laptops')
            ->assertOk();
    }

    public function test_login_returns_a_token_for_an_active_user(): void
    {
        User::factory()->create([
            'email' => 'andi.pratama@asetit.local',
            'password' => 'password',
        ]);

        $this->postJson('/api/login', [
            'email' => 'andi.pratama@asetit.local',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('user.email', 'andi.pratama@asetit.local')
            ->assertJsonStructure(['token', 'user']);
    }

    public function test_second_login_keeps_the_previous_token_valid(): void
    {
        User::factory()->create([
            'email' => 'andi.pratama@asetit.local',
            'password' => 'password',
        ]);

        $first = $this->postJson('/api/login', [
            'email' => 'andi.pratama@asetit.local',
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->postJson('/api/login', [
            'email' => 'andi.pratama@asetit.local',
            'password' => 'password',
        ])->assertOk();

        $this->withToken($first)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('email', 'andi.pratama@asetit.local');
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = User::factory()->create([
            'email' => 'andi.pratama@asetit.local',
            'password' => 'password',
        ]);

        $first = $user->issueApiToken();
        $second = $user->issueApiToken();

        $this->withToken($first)
            ->postJson('/api/logout')
            ->assertOk();

        $this->withToken($first)
            ->getJson('/api/me')
            ->assertUnauthorized();

        $this->withToken($second)
            ->getJson('/api/me')
            ->assertOk();
    }
}
