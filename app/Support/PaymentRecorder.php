<?php

namespace App\Support;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class PaymentRecorder
{
    public function record(
        Student $student,
        int $amountCents,
        PaymentMethod $method,
        ?string $reference,
        string $paidOn,
        User $recordedBy,
    ): Payment {
        return DB::transaction(fn () => Payment::create([
            'campus_id' => $student->campus_id,
            'student_id' => $student->id,
            'receipt_number' => DocumentNumber::next($student->campus_id, 'receipt'),
            'amount_cents' => $amountCents,
            'method' => $method,
            'reference' => $reference,
            'paid_on' => $paidOn,
            'status' => PaymentStatus::Posted,
            'recorded_by' => $recordedBy->id,
        ]));
    }

    /**
     * Payments are never deleted. A mistake is reversed with a reason, and the audit log keeps both.
     */
    public function reverse(Payment $payment, User $user, string $reason): bool
    {
        if ($payment->status === PaymentStatus::Reversed) {
            return false;
        }

        $payment->update([
            'status' => PaymentStatus::Reversed,
            'reversed_by' => $user->id,
            'reversed_at' => now(),
            'reversal_reason' => $reason,
        ]);

        return true;
    }
}
