<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Rental;
use App\Models\Repair;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_401_when_no_token_is_provided(): void
    {
        $this->getJson('/api/notifications')
            ->assertUnauthorized();
    }

    public function test_returns_subscription_rental_and_repair_alerts(): void
    {
        $this->actingAsAdmin();

        Subscription::factory()->create([
            'name' => 'Vercel Pro',
            'next_due_on' => now()->addDays(5)->toDateString(),
        ]);
        Subscription::factory()->create([
            'name' => 'Jauh Tempo',
            'next_due_on' => now()->addDays(60)->toDateString(),
        ]);

        $laptop = Asset::factory()->create(['name' => 'ThinkPad Rental', 'placement' => 'rented']);
        Rental::factory()->create([
            'asset_id' => $laptop->id,
            'borrower' => 'Sinta Lestari',
            'due_on' => now()->subDays(2)->toDateString(),
            'status' => 'active',
        ]);

        $device = Asset::factory()->assigned()->create(['name' => 'Asus Servis']);
        Repair::factory()->create([
            'asset_id' => $device->id,
            'vendor' => 'Asus Center',
            'estimated_done_on' => now()->subDay()->toDateString(),
            'status' => 'in_progress',
        ]);

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Vercel Pro', 'type' => 'subscription'])
            ->assertJsonFragment(['title' => 'ThinkPad Rental', 'type' => 'rental'])
            ->assertJsonFragment(['title' => 'Asus Servis', 'type' => 'repair'])
            ->assertJsonMissing(['title' => 'Jauh Tempo']);
    }

    public function test_hides_alerts_for_menus_the_user_cannot_open(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'menu_permissions' => ['subscriptions'],
        ]);
        $this->withToken($user->issueApiToken());

        Subscription::factory()->create([
            'name' => 'VPN Plus',
            'next_due_on' => now()->addDays(3)->toDateString(),
        ]);
        $laptop = Asset::factory()->create(['placement' => 'rented']);
        Rental::factory()->create([
            'asset_id' => $laptop->id,
            'due_on' => now()->toDateString(),
            'status' => 'active',
        ]);

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonFragment(['title' => 'VPN Plus'])
            ->assertJsonMissing(['type' => 'rental']);
    }
}
