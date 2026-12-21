<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\Repair;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Repair>
 */
class RepairFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory()->assigned(),
            'vendor' => fake()->company(),
            'started_on' => now()->subDays(3)->toDateString(),
            'estimated_done_on' => now()->addDays(7)->toDateString(),
            'warranty_covered' => false,
            'cost' => 750000,
            'status' => 'in_progress',
            'notes' => null,
            'previous_placement' => 'assigned',
            'previous_status' => 'Dipakai',
        ];
    }
}
