<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\Rental;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rental>
 */
class RentalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'borrower' => fake()->name(),
            'department' => 'HR',
            'rented_on' => now()->toDateString(),
            'due_on' => now()->addDays(7)->toDateString(),
            'condition_out' => 'Baik',
            'status' => 'active',
        ];
    }
}
