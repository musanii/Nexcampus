<?php

namespace Database\Factories;

use App\Models\Campus;
use App\Models\Programme;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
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
            'user_id' => User::factory(),
            'programme_id' => Programme::factory(),
            'year_of_study' => 1,
            'status' => 'active',
        ];
    }

    /**
     * Indicate that the student is no longer active.
     */
    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'suspended',
        ]);
    }
}
