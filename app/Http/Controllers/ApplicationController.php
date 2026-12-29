<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Programme;
use App\Support\AdmissionLetter;
use App\Support\KcseGrade;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    /**
     * Personal details the applicant must fill in before submitting.
     *
     * @var list<string>
     */
    private const REQUIRED_DETAILS = [
        'date_of_birth', 'gender', 'national_id', 'phone', 'address',
        'guardian_name', 'guardian_phone', 'previous_school', 'kcse_grade', 'kcse_year',
    ];

    public function show(Request $request): View
    {
        $application = $request->user()->application?->load(['programme', 'documents']);

        return view('applications.show', [
            'application' => $application,
            'programmes' => $application ? collect() : Programme::query()
                ->where('is_active', true)
                ->where('accepting_applications', true)
                ->orderBy('name')
                ->get(),
            'documentTypes' => ApplicationDocument::TYPES,
            'grades' => KcseGrade::ORDER,
            'intake' => config('nexcampus.intake'),
            'feeCents' => Money::toCents(config('nexcampus.application_fee')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->application !== null) {
            return redirect()->route('applications.show');
        }

        $data = $request->validate([
            'programme_id' => ['required', 'integer'],
        ]);

        $programme = Programme::query()
            ->where('is_active', true)
            ->where('accepting_applications', true)
            ->findOrFail($data['programme_id']);

        Application::create([
            'campus_id' => $programme->campus_id,
            'user_id' => $request->user()->id,
            'programme_id' => $programme->id,
            'intake' => config('nexcampus.intake'),
            'status' => ApplicationStatus::Draft,
            'fee_cents' => Money::toCents(config('nexcampus.application_fee')),
        ]);

        return redirect()
            ->route('applications.show')
            ->with('status', 'Application started. Fill in your details and upload your documents.');
    }

    public function update(Request $request): RedirectResponse
    {
        $application = $this->draftFor($request);

        $data = $request->validate([
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(['female', 'male', 'other'])],
            'national_id' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'previous_school' => ['nullable', 'string', 'max:150'],
            'kcse_grade' => ['nullable', Rule::in(KcseGrade::ORDER)],
            'kcse_year' => ['nullable', 'integer', 'between:2000,'.now()->year],
        ]);

        $application->update($data);

        return back()->with('status', 'Details saved.');
    }

    public function submit(Request $request): RedirectResponse
    {
        $application = $this->draftFor($request);

        $missing = array_filter(self::REQUIRED_DETAILS, fn (string $field) => blank($application->{$field}));
        $missingDocuments = $application->missingDocuments();

        if ($missing !== [] || $missingDocuments !== []) {
            $problems = [];

            if ($missing !== []) {
                $problems[] = 'Save all your personal details first.';
            }

            foreach ($missingDocuments as $type) {
                $problems[] = 'Upload your '.strtolower(ApplicationDocument::TYPES[$type]).'.';
            }

            return back()->withErrors(['submit' => $problems]);
        }

        $application->update([
            'status' => ApplicationStatus::Submitted,
            'submitted_at' => now(),
        ]);

        return back()->with('status', 'Application submitted. The admissions office will review it.');
    }

    public function letter(Request $request, AdmissionLetter $letter): View
    {
        $application = $request->user()->application;

        abort_if($application === null || ! $application->hasLetter(), 404);

        return view('admissions.letter', $letter->data($application));
    }

    private function draftFor(Request $request): Application
    {
        $application = $request->user()->application;

        abort_if($application === null, 404);
        abort_unless($application->isDraft(), 403, 'This application has already been submitted.');

        return $application;
    }
}
