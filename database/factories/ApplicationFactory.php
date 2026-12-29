<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Campus;
use App\Models\Programme;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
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
            'intake' => '2027/2028',
            'status' => ApplicationStatus::Draft,
            'fee_cents' => 0,
        ];
    }

    /**
     * Fill in every personal detail the form asks for.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_of_birth' => '2006-04-12',
            'gender' => 'female',
            'national_id' => '38123456',
            'phone' => '0712345678',
            'address' => 'P.O. Box 100, Nairobi',
            'guardian_name' => 'Jane Guardian',
            'guardian_phone' => '0722000111',
            'previous_school' => 'Nairobi Girls High School',
            'kcse_grade' => 'B',
            'kcse_year' => 2026,
        ]);
    }

    /**
     * Mark the application as submitted.
     */
    public function submitted(): static
    {
        return $this->completed()->state(fn (array $attributes) => [
            'status' => ApplicationStatus::Submitted,
            'submitted_at' => now(),
        ]);
    }

    public function withStatus(ApplicationStatus $status): static
    {
        return $this->submitted()->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }
}
