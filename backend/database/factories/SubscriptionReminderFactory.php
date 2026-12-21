<?php

namespace Database\Factories;

use App\Models\Subscription;
use App\Models\SubscriptionReminder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionReminder>
 */
class SubscriptionReminderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subscription_id' => Subscription::factory(),
            'days_before' => 30,
            'due_on' => now()->addDays(30)->toDateString(),
            'sent_at' => now(),
        ];
    }
}
