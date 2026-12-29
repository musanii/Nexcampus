<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Campus;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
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
            'receipt_number' => 'RCT-'.fake()->unique()->numerify('########'),
            'amount_cents' => 100000,
            'method' => PaymentMethod::Cash,
            'reference' => null,
            'paid_on' => today(),
            'status' => PaymentStatus::Posted,
        ];
    }

    /**
     * Indicate that the payment has been reversed.
     */
    public function reversed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Reversed,
            'reversed_at' => now(),
            'reversal_reason' => 'Entered in error',
        ]);
    }
}
