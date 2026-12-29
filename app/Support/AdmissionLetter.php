<?php

namespace App\Support;

use App\Models\Application;

/**
 * Collects what an admission letter shows: the applicant, the programme,
 * the joining instructions and the first semester's compulsory fees.
 */
final class AdmissionLetter
{
    public function __construct(private ApplicationConverter $converter) {}

    /**
     * @return array<string, mixed>
     */
    public function data(Application $application): array
    {
        $application->loadMissing(['user', 'programme', 'campus']);

        $structure = $this->converter->firstSemesterStructure($application);
        $items = $structure?->items()->where('is_optional', false)->get() ?? collect();

        return [
            'application' => $application,
            'structure' => $structure,
            'items' => $items,
            'totalCents' => (int) $items->sum('amount_cents'),
            'instructions' => config('nexcampus.joining_instructions'),
        ];
    }
}
