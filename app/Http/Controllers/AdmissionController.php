<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Programme;
use App\Support\AdmissionLetter;
use App\Support\ApplicationConverter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdmissionController extends Controller
{
    public function index(Request $request): View
    {
        $status = ApplicationStatus::tryFrom((string) $request->query('status'));

        $applications = Application::query()
            ->with(['user', 'programme'])
            ->where('status', '!=', ApplicationStatus::Draft)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($request->query('programme_id'), fn ($query, $id) => $query->where('programme_id', $id))
            ->latest('submitted_at')
            ->simplePaginate(25)
            ->withQueryString();

        return view('admissions.index', [
            'applications' => $applications,
            'programmes' => Programme::orderBy('name')->get(),
            'statuses' => array_filter(ApplicationStatus::cases(), fn ($case) => $case !== ApplicationStatus::Draft),
            'selectedStatus' => $status,
            'selectedProgramme' => $request->query('programme_id'),
        ]);
    }

    public function show(Application $application, ApplicationConverter $converter): View
    {
        $application->load(['user', 'programme', 'documents', 'student']);

        return view('admissions.show', [
            'application' => $application,
            'structure' => $converter->firstSemesterStructure($application),
        ]);
    }

    public function recordFee(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate([
            'fee_reference' => ['required', 'string', 'max:60'],
        ]);

        if (! $application->isFeeOutstanding()) {
            return back()->withErrors(['action' => 'There is no application fee outstanding.']);
        }

        $application->update([
            'fee_paid_at' => now(),
            'fee_reference' => $data['fee_reference'],
        ]);

        return back()->with('status', 'Application fee recorded.');
    }

    public function shortlist(Application $application): RedirectResponse
    {
        if (! $application->canBeShortlisted()) {
            return back()->withErrors(['action' => 'This application cannot be shortlisted. Check its status and application fee.']);
        }

        $application->update(['status' => ApplicationStatus::Shortlisted]);

        return back()->with('status', 'Application shortlisted.');
    }

    public function accept(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate([
            'decision_note' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $application->canBeAccepted()) {
            return back()->withErrors(['action' => 'This application cannot be accepted. Check its status and application fee.']);
        }

        $application->update([
            'status' => ApplicationStatus::Accepted,
            'decided_at' => now(),
            'decided_by' => $request->user()->id,
            'decision_note' => $data['decision_note'] ?? null,
        ]);

        return back()->with('status', 'Application accepted. Admit the student to create their record.');
    }

    public function reject(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate([
            'decision_note' => ['required', 'string', 'max:255'],
        ]);

        if (! $application->canBeRejected()) {
            return back()->withErrors(['action' => 'This application can no longer be declined.']);
        }

        $application->update([
            'status' => ApplicationStatus::Rejected,
            'decided_at' => now(),
            'decided_by' => $request->user()->id,
            'decision_note' => $data['decision_note'],
        ]);

        return back()->with('status', 'Application declined.');
    }

    public function convert(Request $request, Application $application, ApplicationConverter $converter): RedirectResponse
    {
        if ($application->status !== ApplicationStatus::Accepted) {
            return back()->withErrors(['action' => 'Only an accepted application can be admitted.']);
        }

        $student = $converter->convert($application, $request->user());

        return back()->with('status', "Admitted. Admission number {$student->user->reference_no} issued.");
    }

    public function letter(Application $application, AdmissionLetter $letter): View
    {
        abort_unless($application->hasLetter(), 404);

        return view('admissions.letter', $letter->data($application));
    }
}
