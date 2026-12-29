<?php

namespace App\Support;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\FeeStructure;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Turns an accepted application into a student record without re-entering anything:
 * the applicant's account becomes the student's account, with an admission number
 * and the first semester's invoice.
 */
final class ApplicationConverter
{
    public function __construct(private InvoiceGenerator $invoices) {}

    public function convert(Application $application, User $decidedBy): Student
    {
        if ($application->status !== ApplicationStatus::Accepted) {
            throw new InvalidArgumentException('Only an accepted application can be converted.');
        }

        return DB::transaction(function () use ($application): Student {
            $user = $application->user;

            $user->update([
                'user_type' => 'student',
                'reference_no' => DocumentNumber::next($application->campus_id, 'admission'),
                'phone' => $application->phone ?? $user->phone,
            ]);
            $user->syncRoles([Roles::STUDENT]);

            $student = Student::create([
                'campus_id' => $application->campus_id,
                'user_id' => $user->id,
                'programme_id' => $application->programme_id,
                'year_of_study' => 1,
                'status' => 'active',
            ]);

            $application->update([
                'status' => ApplicationStatus::Converted,
                'student_id' => $student->id,
            ]);

            $structure = $this->firstSemesterStructure($application);

            if ($structure !== null) {
                $this->invoices->issueTo($student, $structure);
            }

            return $student;
        });
    }

    /**
     * The fee structure for the applicant's first semester, which also feeds the admission letter.
     */
    public function firstSemesterStructure(Application $application): ?FeeStructure
    {
        return FeeStructure::query()
            ->where('programme_id', $application->programme_id)
            ->where('academic_year', $application->intake)
            ->where('year_of_study', 1)
            ->where('semester', 1)
            ->where('is_active', true)
            ->first();
    }
}
