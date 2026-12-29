<?php

namespace Database\Factories;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    public function definition(): array
    {
        $code = 'AST-'.fake()->unique()->numerify('####');
        $purchaseDate = now()->subMonths(6);

        return [
            'code' => $code,
            'barcode' => 'IT-AERIS-LP-'.$purchaseDate->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'name' => fake()->randomElement(['Dell Latitude 5440', 'Lenovo ThinkPad T14', 'HP EliteBook 840']),
            'category' => 'Laptop',
            'brand' => fake()->randomElement(['Dell', 'Lenovo', 'HP']),
            'company' => 'aeris',
            'specs' => 'Intel Core i5, 16GB RAM, 512GB SSD',
            'processor' => 'Intel',
            'processor_type' => 'Intel Core i5',
            'ram' => '16GB RAM',
            'storage' => '512GB SSD',
            'gpu' => 'Intel',
            'gpu_type' => 'Intel Iris Xe',
            'serial' => strtoupper(fake()->unique()->bothify('SN########')),
            'status' => 'Tersedia',
            'placement' => 'stock',
            'condition' => 'Baik',
            'department' => 'IT',
            'assigned_to' => null,
            'location' => 'Warehouse',
            'purchase_date' => $purchaseDate->toDateString(),
            'price' => 15000000,
            'warranty_end' => now()->addYear()->toDateString(),
            'last_maintenance' => now()->subMonths(6)->toDateString(),
        ];
    }

    public function assigned(): static
    {
        return $this->state(fn () => [
            'status' => 'Dipakai',
            'placement' => 'assigned',
            'assigned_to' => fake()->name(),
            'department' => 'Finance',
            'location' => 'Headquarter',
        ]);
    }
}
