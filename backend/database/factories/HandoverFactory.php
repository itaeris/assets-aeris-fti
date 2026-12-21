<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\Handover;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Handover>
 */
class HandoverFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory()->assigned(),
            'employee_name' => fake()->name(),
            'department' => 'Finance',
            'reason' => 'other',
            'received_on' => now()->toDateString(),
            'returned_to_stock' => false,
            'account_deactivated' => false,
        ];
    }
}
