<?php

namespace App\Support;

use App\Enums\InvoiceStatus;
use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

final class InvoiceGenerator
{
    /**
     * Invoice every active student the structure applies to who has not been invoiced for it yet.
     *
     * @return array{created: int, skipped: int}
     */
    public function generate(FeeStructure $structure): array
    {
        $students = Student::query()
            ->where('campus_id', $structure->campus_id)
            ->where('programme_id', $structure->programme_id)
            ->where('year_of_study', $structure->year_of_study)
            ->where('status', 'active')
            ->get();

        $created = 0;
        $skipped = 0;

        foreach ($students as $student) {
            if ($this->issueTo($student, $structure) === null) {
                $skipped++;

                continue;
            }

            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    /**
     * Invoice one student for a structure. Returns null when there is nothing to invoice
     * or the student already has an invoice for this structure.
     */
    public function issueTo(Student $student, FeeStructure $structure): ?Invoice
    {
        $items = $structure->items()->where('is_optional', false)->get();

        if ($items->isEmpty()) {
            return null;
        }

        $alreadyInvoiced = Invoice::query()
            ->where('student_id', $student->id)
            ->where('fee_structure_id', $structure->id)
            ->exists();

        if ($alreadyInvoiced) {
            return null;
        }

        return DB::transaction(function () use ($structure, $student, $items): Invoice {
            $invoice = Invoice::create([
                'campus_id' => $structure->campus_id,
                'student_id' => $student->id,
                'fee_structure_id' => $structure->id,
                'number' => DocumentNumber::next($structure->campus_id, 'invoice'),
                'academic_year' => $structure->academic_year,
                'semester' => $structure->semester,
                'issued_on' => today(),
                'total_cents' => (int) $items->sum('amount_cents'),
                'status' => InvoiceStatus::Issued,
            ]);

            foreach ($items as $item) {
                $invoice->items()->create([
                    'description' => $item->name,
                    'amount_cents' => $item->amount_cents,
                ]);
            }

            return $invoice;
        });
    }
}
