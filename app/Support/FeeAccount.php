<?php

namespace App\Support;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Student;

/**
 * A student's fee position and clearance. This is the single place that decides
 * whether a student is cleared; Exams, Results and Hostel must read it, not recompute it.
 */
final class FeeAccount
{
    public function __construct(
        public readonly int $invoicedCents,
        public readonly int $paidCents,
    ) {}

    public static function for(Student $student): self
    {
        $invoiced = $student->invoices()
            ->where('status', InvoiceStatus::Issued)
            ->sum('total_cents');

        $paid = $student->payments()
            ->where('status', PaymentStatus::Posted)
            ->sum('amount_cents');

        return new self((int) $invoiced, (int) $paid);
    }

    /**
     * What is still owed. Negative means the student is in credit.
     */
    public function balanceCents(): int
    {
        return $this->invoicedCents - $this->paidCents;
    }

    /**
     * Cleared when the share paid reaches the percentage the college has set.
     */
    public function isCleared(): bool
    {
        $required = (int) config('nexcampus.clearance_percent', 100);

        return $this->paidCents * 100 >= $this->invoicedCents * $required;
    }
}
