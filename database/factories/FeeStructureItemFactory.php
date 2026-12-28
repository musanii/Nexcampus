<?php

namespace Database\Factories;

use App\Models\FeeStructure;
use App\Models\FeeStructureItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeStructureItem>
 */
class FeeStructureItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fee_structure_id' => FeeStructure::factory(),
            'name' => fake()->word(),
            'amount_cents' => 100000,
            'is_optional' => false,
        ];
    }

    /**
     * Indicate that the charge is optional for the student.
     */
    public function optional(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_optional' => true,
        ]);
    }
}
