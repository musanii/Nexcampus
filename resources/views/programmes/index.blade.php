@extends('layouts.app')

@section('title', 'Programmes - NexCampus')
@section('eyebrow', 'Administration')
@section('heading', 'Programmes')

@section('content')
    <section class="card" aria-label="Programme list">
        <h2>All programmes</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Code</th>
                        <th>Years</th>
                        <th>Minimum KCSE</th>
                        <th>Applications</th>
                        <th>Students</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($programmes as $programme)
                        <tr>
                            <td>{{ $programme->name }}</td>
                            <td>{{ $programme->code }}</td>
                            <td>{{ $programme->years }}</td>
                            <td>{{ $programme->min_kcse_grade ?? 'None set' }}</td>
                            <td>{{ $programme->accepting_applications ? 'Open' : 'Closed' }}</td>
                            <td>{{ $programme->students_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No programmes yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card" aria-label="Add a programme">
        <h2>Add a programme</h2>
        <form method="POST" action="{{ route('programmes.store') }}" class="form-grid">
            @csrf
            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required>
                @error('name') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="code">Code</label>
                <input id="code" name="code" type="text" value="{{ old('code') }}" required>
                @error('code') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="years">Years of study</label>
                <input id="years" name="years" type="number" min="1" max="6" value="{{ old('years', 3) }}" required>
                @error('years') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="min_kcse_grade">Minimum KCSE grade</label>
                <select id="min_kcse_grade" name="min_kcse_grade">
                    <option value="">No minimum</option>
                    @foreach ($grades as $grade)
                        <option value="{{ $grade }}" @selected(old('min_kcse_grade') === $grade)>{{ $grade }}</option>
                    @endforeach
                </select>
                @error('min_kcse_grade') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <label class="check">
                <input type="checkbox" name="accepting_applications" value="1" checked>
                Accepting applications
            </label>
            <div class="field" style="justify-content:flex-end">
                <button type="submit" class="btn">Add programme</button>
            </div>
        </form>
    </section>
@endsection
