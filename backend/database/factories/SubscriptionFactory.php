<?php

namespace Database\Factories;

use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Microsoft 365', 'Google Workspace', 'Adobe CC', 'Zoom']),
            'vendor' => fake()->company(),
            'website_url' => 'https://example.com',
            'usage_reason' => 'Dipakai untuk operasional tim',
            'department' => fake()->randomElement(['IT', 'Finance', 'Marketing']),
            'billing_cycle' => 'monthly',
            'cost_mode' => 'fixed',
            'currency' => 'IDR',
            'payment_method' => 'cc',
            'amount' => 1500000,
            'started_on' => now()->subMonths(2)->toDateString(),
            'next_due_on' => now()->addDays(20)->toDateString(),
            'status' => 'active',
            'decision' => null,
            'notes' => null,
        ];
    }

    public function discontinued(): static
    {
        return $this->state(fn () => [
            'status' => 'discontinued',
            'decision' => 'stop',
        ]);
    }
}
