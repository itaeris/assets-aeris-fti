<?php

namespace Database\Factories;

use App\Models\Part;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Part>
 */
class PartFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'PRT-'.fake()->unique()->numerify('####'),
            'name' => fake()->randomElement(['RAM DDR4 16GB', 'SSD NVMe 1TB', 'GPU RTX 4060']),
            'serial' => strtoupper(fake()->unique()->bothify('PSN########')),
            'category' => fake()->randomElement(['RAM', 'SSD', 'GPU']),
            'company' => 'aeris',
            'barcode' => fn (array $attributes) => 'IT-AERIS-PART-'.$attributes['category'].'-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'spec' => fake()->optional()->sentence(3),
            'quantity' => 5,
            'location' => 'Warehouse',
            'assigned_to' => null,
            'purchase_date' => now()->toDateString(),
            'notes' => null,
        ];
    }
}
