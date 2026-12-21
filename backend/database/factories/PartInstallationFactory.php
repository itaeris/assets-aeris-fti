<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\Part;
use App\Models\PartInstallation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PartInstallation>
 */
class PartInstallationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'part_id' => Part::factory(),
            'asset_id' => Asset::factory()->assigned(),
            'quantity' => 1,
            'installed_on' => now()->toDateString(),
            'installed_by' => fake()->name(),
            'notes' => null,
        ];
    }
}
