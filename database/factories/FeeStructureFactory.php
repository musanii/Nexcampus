<?php

namespace Database\Factories;

use App\Models\Campus;
use App\Models\FeeStructure;
use App\Models\Programme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeStructure>
 */
class FeeStructureFactory extends Factory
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
            'programme_id' => Programme::factory(),
            'academic_year' => '2026/2027',
            'year_of_study' => 1,
            'semester' => 1,
            'name' => 'Year 1 Semester 1',
            'is_active' => true,
        ];
    }
}
