@extends('layouts.app')
@use('App\Support\Money')

@section('title', 'My application - NexCampus')
@section('eyebrow', 'Intake '.$intake)
@section('heading', 'My application')

@section('content')
    @if ($application === null)
        <form method="POST" action="{{ route('applications.store') }}" class="card">
            @csrf
            <h2>Choose a programme</h2>
            @if ($feeCents > 0)
                <p class="muted">The application fee is {{ Money::format($feeCents) }}. You can pay it at the college or through the admissions office, who will record it against your application.</p>
            @endif
            @forelse ($programmes as $programme)
                <label class="check">
                    <input type="radio" name="programme_id" value="{{ $programme->id }}" required>
                    {{ $programme->name }}
                    @if ($programme->min_kcse_grade)
                        <span class="muted">(minimum KCSE grade {{ $programme->min_kcse_grade }})</span>
                    @endif
                </label>
            @empty
                <p>No programmes are open for applications right now.</p>
            @endforelse
            @error('programme_id') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            @if ($programmes->isNotEmpty())
                <div class="actions"><button type="submit" class="btn">Start my application</button></div>
            @endif
        </form>
    @else
        <section class="stats" aria-label="Application status">
            <div class="card">
                <div class="stat-label">Programme</div>
                <div class="stat-value">{{ $application->programme->name }}</div>
            </div>
            <div class="card">
                <div class="stat-label">Status</div>
                <div><span class="badge {{ $application->status->badgeClass() }}">{{ $application->status->label() }}</span></div>
                @if ($application->hasLetter())
                    <a href="{{ route('applications.letter') }}">Open your admission letter</a>
                @endif
                @if ($application->status === \App\Enums\ApplicationStatus::Rejected && $application->decision_note)
                    <p class="muted">{{ $application->decision_note }}</p>
                @endif
            </div>
            @if ($application->fee_cents > 0)
                <div class="card">
                    <div class="stat-label">Application fee</div>
                    <div class="stat-value">{{ Money::format($application->fee_cents) }}</div>
                    @if ($application->fee_paid_at)
                        <span class="badge badge-ok">Paid</span>
                    @else
                        <span class="badge badge-warn">Not yet paid</span>
                    @endif
                </div>
            @endif
        </section>

        @if ($errors->has('submit'))
            <div class="card" role="alert">
                @foreach ($errors->get('submit') as $messages)
                    @foreach ((array) $messages as $message)
                        <span class="field-error">{{ $message }}</span>
                    @endforeach
                @endforeach
            </div>
        @endif

        <section class="card" aria-label="Personal details">
            <h2>Personal details</h2>
            @if ($application->isDraft())
                <form method="POST" action="{{ route('applications.update') }}" class="form-grid">
                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label for="date_of_birth">Date of birth</label>
                        <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth', $application->date_of_birth?->format('Y-m-d')) }}">
                        @error('date_of_birth') <span class="field-error" role="alert">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender">
                            <option value="">Choose</option>
                            @foreach (['female' => 'Female', 'male' => 'Male', 'other' => 'Other'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('gender', $application->gender) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('gender') <span class="field-error" role="alert">{{ $message }}</span> @enderror
                    </div>
                    @foreach ([
                        'national_id' => 'National ID or birth certificate number',
                        'phone' => 'Phone',
                        'address' => 'Postal or home address',
                        'guardian_name' => 'Parent or guardian name',
                        'guardian_phone' => 'Parent or guardian phone',
                        'previous_school' => 'Previous school',
                    ] as $field => $label)
                        <div class="field">
                            <label for="{{ $field }}">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="text" value="{{ old($field, $application->{$field}) }}">
                            @error($field) <span class="field-error" role="alert">{{ $message }}</span> @enderror
                        </div>
                    @endforeach
                    <div class="field">
                        <label for="kcse_grade">KCSE mean grade</label>
                        <select id="kcse_grade" name="kcse_grade">
                            <option value="">Choose</option>
                            @foreach ($grades as $grade)
                                <option value="{{ $grade }}" @selected(old('kcse_grade', $application->kcse_grade) === $grade)>{{ $grade }}</option>
                            @endforeach
                        </select>
                        @error('kcse_grade') <span class="field-error" role="alert">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="kcse_year">KCSE year</label>
                        <input id="kcse_year" name="kcse_year" type="number" min="2000" max="{{ now()->year }}" value="{{ old('kcse_year', $application->kcse_year) }}">
                        @error('kcse_year') <span class="field-error" role="alert">{{ $message }}</span> @enderror
                    </div>
                    <div class="field" style="justify-content:flex-end">
                        <button type="submit" class="btn">Save details</button>
                    </div>
                </form>
            @else
                <dl class="details">
                    <dt>Date of birth</dt><dd>{{ $application->date_of_birth?->format('d M Y') }}</dd>
                    <dt>National ID</dt><dd>{{ $application->national_id }}</dd>
                    <dt>Phone</dt><dd>{{ $application->phone }}</dd>
                    <dt>KCSE</dt><dd>{{ $application->kcse_grade }} ({{ $application->kcse_year }})</dd>
                    <dt>Submitted</dt><dd>{{ $application->submitted_at?->format('d M Y H:i') }}</dd>
                </dl>
            @endif
        </section>

        <section class="card" aria-label="Documents">
            <h2>Documents</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Type</th><th>File</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($application->documents as $document)
                            <tr>
                                <td>{{ $document->typeLabel() }}</td>
                                <td><a href="{{ route('applications.documents.download', $document) }}">{{ $document->original_name }}</a></td>
                                <td>
                                    @if ($application->isDraft())
                                        <form method="POST" action="{{ route('applications.documents.destroy', $document) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-small btn-ghost">Remove</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3">No documents uploaded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($application->isDraft())
                <form method="POST" action="{{ route('applications.documents.store') }}" enctype="multipart/form-data" class="form-grid">
                    @csrf
                    <div class="field">
                        <label for="type">Document type</label>
                        <select id="type" name="type" required>
                            @foreach ($documentTypes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('type') <span class="field-error" role="alert">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="file">File (PDF, JPG or PNG, up to 4 MB)</label>
                        <input id="file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png" required>
                        @error('file') <span class="field-error" role="alert">{{ $message }}</span> @enderror
                    </div>
                    <div class="field" style="justify-content:flex-end">
                        <button type="submit" class="btn">Upload</button>
                    </div>
                </form>
            @endif
        </section>

        @if ($application->isDraft())
            <section class="card" aria-label="Submit">
                <h2>Submit your application</h2>
                <p class="muted">Check your details and documents first. You cannot change them after you submit.</p>
                <form method="POST" action="{{ route('applications.submit') }}">
                    @csrf
                    <button type="submit" class="btn">Submit application</button>
                </form>
            </section>
        @endif
    @endif
@endsection
