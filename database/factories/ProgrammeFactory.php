<?php

namespace Database\Factories;

use App\Models\Campus;
use App\Models\Programme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Programme>
 */
class ProgrammeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'campus_id' => Campus::factory(),
            'name' => 'Diploma in '.fake()->unique()->words(2, true),
            'code' => strtoupper(fake()->unique()->lexify('????')),
            'years' => 3,
            'is_active' => true,
        ];
    }
}
