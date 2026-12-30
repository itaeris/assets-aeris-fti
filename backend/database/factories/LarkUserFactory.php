<?php

namespace Database\Factories;

use App\Models\LarkUser;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LarkUser>
 */
class LarkUserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'open_id' => 'ou_'.fake()->unique()->bothify('????????'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'synced_at' => now(),
        ];
    }
}
