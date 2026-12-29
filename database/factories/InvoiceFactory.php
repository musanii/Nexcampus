<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Campus;
use App\Models\Invoice;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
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
            'student_id' => Student::factory(),
            'fee_structure_id' => null,
            'number' => 'INV-'.fake()->unique()->numerify('########'),
            'academic_year' => '2026/2027',
            'semester' => 1,
            'issued_on' => today(),
            'total_cents' => 5000000,
            'status' => InvoiceStatus::Issued,
        ];
    }

    /**
     * Indicate that the invoice has been cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InvoiceStatus::Cancelled,
        ]);
    }
}
