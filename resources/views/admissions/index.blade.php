@extends('layouts.app')

@section('title', 'Applications - NexCampus')
@section('eyebrow', 'Admissions')
@section('heading', 'Applications')

@section('content')
    <form method="GET" action="{{ route('admissions.index') }}" class="card filters">
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($selectedStatus === $status)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="programme_id">Programme</label>
            <select id="programme_id" name="programme_id">
                <option value="">All</option>
                @foreach ($programmes as $programme)
                    <option value="{{ $programme->id }}" @selected((string) $selectedProgramme === (string) $programme->id)>{{ $programme->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn">Filter</button>
    </form>

    <section class="card" aria-label="Applications">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Applicant</th>
                        <th>Programme</th>
                        <th>KCSE</th>
                        <th>Submitted</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr>
                            <td><a href="{{ route('admissions.show', $application) }}">{{ $application->user->name }}</a></td>
                            <td>{{ $application->programme->name }}</td>
                            <td>{{ $application->kcse_grade ?? '-' }}</td>
                            <td>{{ $application->submitted_at?->format('d M Y') }}</td>
                            <td><span class="badge {{ $application->status->badgeClass() }}">{{ $application->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No applications match.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['paginator' => $applications])
    </section>
@endsection
