<?php

namespace Tests\Feature;

use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExchangeRateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAdmin();
    }

    public function test_usd_to_idr_rate_is_returned_from_live_provider(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'open.er-api.com/*' => Http::response([
                'result' => 'success',
                'time_last_update_utc' => 'Mon, 21 Dec 2026 00:02:31 +0000',
                'rates' => ['IDR' => 16000.25],
            ]),
        ]);

        $this->getJson('/api/exchange-rates/usd-idr')
            ->assertOk()
            ->assertJsonPath('base', 'USD')
            ->assertJsonPath('quote', 'IDR')
            ->assertJsonPath('rate', 16000.25)
            ->assertJsonPath('source', 'open.er-api.com');
    }

    public function test_usd_subscription_monthly_cost_is_converted_to_rupiah(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'open.er-api.com/*' => Http::response([
                'result' => 'success',
                'rates' => ['IDR' => 16000],
            ]),
        ]);

        Subscription::factory()->create([
            'currency' => 'USD',
            'amount' => 20,
            'billing_cycle' => 'monthly',
        ]);

        $this->getJson('/api/subscriptions')
            ->assertOk()
            ->assertJsonPath('monthly_cost', 320000)
            ->assertJsonPath('data.0.currency', 'USD')
            ->assertJsonPath('data.0.amount_idr', 320000);
    }

    public function test_subscription_stores_cc_va_or_qris_payment_method(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'open.er-api.com/*' => Http::response([
                'result' => 'success',
                'rates' => ['IDR' => 16000],
            ]),
        ]);

        $this->postJson('/api/subscriptions', [
            'name' => 'Cursor Ultra',
            'vendor' => 'Anysphere, Inc.',
            'website_url' => 'https://cursor.com',
            'usage_reason' => 'Dipakai untuk coding harian',
            'department' => 'IT',
            'billing_cycle' => 'monthly',
            'currency' => 'USD',
            'payment_method' => 'qris',
            'amount' => 200,
            'started_on' => '2026-11-30',
        ])
            ->assertCreated()
            ->assertJsonPath('payment_method', 'qris')
            ->assertJsonPath('website_url', 'https://cursor.com')
            ->assertJsonPath('usage_reason', 'Dipakai untuk coding harian')
            ->assertJsonPath('next_due_on', '2026-12-30');

        $this->assertDatabaseHas('subscription_payments', [
            'payment_method' => 'qris',
            'amount' => 200,
            'paid_on' => '2026-11-30 00:00:00',
        ]);

        $this->postJson('/api/subscriptions', [
            'name' => 'Cursor Ultra',
            'vendor' => 'Anysphere, Inc.',
            'website_url' => 'https://cursor.com',
            'usage_reason' => 'Dipakai untuk coding harian',
            'department' => 'IT',
            'billing_cycle' => 'monthly',
            'currency' => 'USD',
            'payment_method' => 'transfer',
            'amount' => 200,
            'started_on' => '2026-11-30',
        ])->assertUnprocessable()->assertJsonValidationErrors('payment_method');

        $this->postJson('/api/subscriptions', [
            'name' => 'Cursor Ultra',
            'vendor' => 'Anysphere, Inc.',
            'department' => 'IT',
            'billing_cycle' => 'monthly',
            'currency' => 'USD',
            'payment_method' => 'cc',
            'amount' => 200,
            'started_on' => '2026-11-30',
        ])->assertUnprocessable()->assertJsonValidationErrors(['website_url', 'usage_reason']);
    }

    public function test_variable_subscription_monthly_cost_follows_latest_payment(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'open.er-api.com/*' => Http::response([
                'result' => 'success',
                'rates' => ['IDR' => 16000],
            ]),
        ]);

        $subscription = Subscription::factory()->create([
            'currency' => 'USD',
            'amount' => 20,
            'billing_cycle' => 'monthly',
            'cost_mode' => 'variable',
            'next_due_on' => '2026-12-30',
        ]);
        $subscription->payments()->create([
            'paid_on' => '2026-11-30',
            'amount' => 20,
            'currency' => 'USD',
            'payment_method' => 'cc',
        ]);

        $this->postJson("/api/subscriptions/{$subscription->id}/payments", [
            'paid_on' => '2026-12-30',
            'amount' => 35,
            'currency' => 'USD',
            'payment_method' => 'cc',
        ])->assertCreated();

        $this->getJson('/api/subscriptions')
            ->assertOk()
            ->assertJsonPath('data.0.cost_mode', 'variable')
            ->assertJsonPath('data.0.amount', 35)
            ->assertJsonPath('monthly_cost', 560000);
    }

    public function test_exchange_rate_falls_back_when_primary_provider_fails(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'open.er-api.com/*' => Http::response(['result' => 'error'], 500),
            'cdn.jsdelivr.net/*' => Http::response([
                'date' => '2026-12-21',
                'usd' => ['idr' => 16100],
            ]),
        ]);

        $this->getJson('/api/exchange-rates/usd-idr')
            ->assertOk()
            ->assertJsonPath('rate', 16100)
            ->assertJsonPath('source', 'currency-api');
    }
}
