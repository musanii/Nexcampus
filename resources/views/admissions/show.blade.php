@extends('layouts.app')
@use('App\Support\Money')

@section('title', $application->user->name.' - NexCampus')
@section('eyebrow', $application->programme->name.', intake '.$application->intake)
@section('heading', $application->user->name)

@section('content')
    @error('action')
        <div class="card" role="alert"><span class="field-error">{{ $message }}</span></div>
    @enderror

    <section class="stats" aria-label="Summary">
        <div class="card">
            <div class="stat-label">Status</div>
            <div><span class="badge {{ $application->status->badgeClass() }}">{{ $application->status->label() }}</span></div>
            @if ($application->decision_note)
                <p class="muted">{{ $application->decision_note }}</p>
            @endif
        </div>
        <div class="card">
            <div class="stat-label">KCSE grade</div>
            <div class="stat-value">{{ $application->kcse_grade ?? '-' }}</div>
            @php($criteria = $application->meetsCriteria())
            @if ($criteria === null)
                <span class="muted">No minimum set for this programme.</span>
            @elseif ($criteria)
                <span class="badge badge-ok">Meets the minimum ({{ $application->programme->min_kcse_grade }})</span>
            @else
                <span class="badge badge-bad">Below the minimum ({{ $application->programme->min_kcse_grade }})</span>
            @endif
        </div>
        <div class="card">
            <div class="stat-label">Application fee</div>
            @if ($application->fee_cents === 0)
                <div class="stat-value">None</div>
            @else
                <div class="stat-value">{{ Money::format($application->fee_cents) }}</div>
                @if ($application->fee_paid_at)
                    <span class="badge badge-ok">Paid, ref {{ $application->fee_reference }}</span>
                @else
                    <span class="badge badge-warn">Not yet paid</span>
                    <form method="POST" action="{{ route('admissions.fee', $application) }}" class="inline-form">
                        @csrf
                        <label class="muted" for="fee_reference">Reference</label>
                        <input id="fee_reference" name="fee_reference" type="text" required>
                        <button type="submit" class="btn btn-small btn-ghost">Record payment</button>
                    </form>
                    @error('fee_reference') <span class="field-error" role="alert">{{ $message }}</span> @enderror
                @endif
            @endif
        </div>
    </section>

    <section class="card" aria-label="Applicant details">
        <h2>Applicant details</h2>
        <dl class="details">
            <dt>Email</dt><dd>{{ $application->user->email }}</dd>
            <dt>Phone</dt><dd>{{ $application->phone }}</dd>
            <dt>Date of birth</dt><dd>{{ $application->date_of_birth?->format('d M Y') }}</dd>
            <dt>Gender</dt><dd>{{ ucfirst((string) $application->gender) }}</dd>
            <dt>National ID</dt><dd>{{ $application->national_id }}</dd>
            <dt>Address</dt><dd>{{ $application->address }}</dd>
            <dt>Guardian</dt><dd>{{ $application->guardian_name }}, {{ $application->guardian_phone }}</dd>
            <dt>Previous school</dt><dd>{{ $application->previous_school }}</dd>
            <dt>KCSE</dt><dd>{{ $application->kcse_grade }} ({{ $application->kcse_year }})</dd>
            <dt>Submitted</dt><dd>{{ $application->submitted_at?->format('d M Y H:i') }}</dd>
        </dl>
    </section>

    <section class="card" aria-label="Documents">
        <h2>Documents</h2>
        <ul>
            @forelse ($application->documents as $document)
                <li>{{ $document->typeLabel() }}: <a href="{{ route('applications.documents.download', $document) }}">{{ $document->original_name }}</a></li>
            @empty
                <li>No documents uploaded.</li>
            @endforelse
        </ul>
    </section>

    <section class="card" aria-label="Decision">
        <h2>Decision</h2>

        @if ($application->canBeShortlisted())
            <form method="POST" action="{{ route('admissions.shortlist', $application) }}">
                @csrf
                <button type="submit" class="btn btn-ghost">Shortlist</button>
            </form>
        @endif

        @if ($application->canBeAccepted())
            <form method="POST" action="{{ route('admissions.accept', $application) }}" class="inline-form">
                @csrf
                <label class="muted" for="accept_note">Note (optional)</label>
                <input id="accept_note" name="decision_note" type="text">
                <button type="submit" class="btn">Accept</button>
            </form>
        @endif

        @if ($application->canBeRejected())
            <form method="POST" action="{{ route('admissions.reject', $application) }}" class="inline-form">
                @csrf
                <label class="muted" for="reject_note">Reason</label>
                <input id="reject_note" name="decision_note" type="text" required>
                <button type="submit" class="btn btn-ghost">Decline</button>
            </form>
            @error('decision_note') <span class="field-error" role="alert">{{ $message }}</span> @enderror
        @endif

        @if ($application->status === \App\Enums\ApplicationStatus::Accepted)
            <form method="POST" action="{{ route('admissions.convert', $application) }}">
                @csrf
                <p class="muted">
                    Admitting creates the student record and an admission number
                    @if ($structure)
                        and issues the first invoice from "{{ $structure->name }}".
                    @else
                        . There is no fee structure for this intake yet, so no invoice will be issued.
                    @endif
                </p>
                <button type="submit" class="btn">Admit student</button>
            </form>
        @endif

        @if ($application->hasLetter())
            <a href="{{ route('admissions.letter', $application) }}">Open the admission letter</a>
        @endif

        @if ($application->student)
            <a href="{{ route('fees.statements.show', $application->student) }}">Open the fee statement</a>
        @endif
    </section>
@endsection
