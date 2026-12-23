<?php

namespace Database\Factories;

use App\Enums\AssetType;
use App\Models\Asset;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Asset> */
class AssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => AssetType::Room,
            'code' => fake()->unique()->bothify('AST-####??'),
            'name' => 'Ruang '.fake()->lastName(),
            'location' => 'Lantai '.fake()->numberBetween(1, 5),
            'capacity' => 10,
        ];
    }

    public function vehicle(): static
    {
        return $this->state(['type' => AssetType::Vehicle, 'name' => 'Mobil Dinas', 'capacity' => 7]);
    }

    public function tool(int $quantity = 1): static
    {
        return $this->state(['type' => AssetType::Tool, 'name' => 'Proyektor', 'capacity' => null, 'quantity' => $quantity]);
    }

    public function withoutApproval(): static
    {
        return $this->state(['requires_approval' => false]);
    }
}
