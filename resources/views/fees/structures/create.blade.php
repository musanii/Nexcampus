@extends('layouts.app')

@section('title', 'New fee structure - NexCampus')
@section('eyebrow', 'Fee management')
@section('heading', 'New fee structure')

@section('content')
    <form method="POST" action="{{ route('fees.structures.store') }}" class="card">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="programme_id">Programme</label>
                <select id="programme_id" name="programme_id" required>
                    <option value="">Choose a programme</option>
                    @foreach ($programmes as $programme)
                        <option value="{{ $programme->id }}" @selected(old('programme_id') == $programme->id)>{{ $programme->name }}</option>
                    @endforeach
                </select>
                @error('programme_id') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="academic_year">Academic year</label>
                <input id="academic_year" name="academic_year" type="text" placeholder="2026/2027" value="{{ old('academic_year') }}" required>
                @error('academic_year') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="year_of_study">Year of study</label>
                <input id="year_of_study" name="year_of_study" type="number" min="1" max="6" value="{{ old('year_of_study', 1) }}" required>
                @error('year_of_study') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="semester">Semester</label>
                <input id="semester" name="semester" type="number" min="1" max="3" value="{{ old('semester', 1) }}" required>
                @error('semester') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" placeholder="Year 1 Semester 1" value="{{ old('name') }}" required>
                @error('name') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
        </div>

        <h2>Fee items</h2>
        <p class="muted">Optional items are listed on the structure but are not added to invoices automatically.</p>
        @error('items') <span class="field-error" role="alert">{{ $message }}</span> @enderror

        @foreach (range(0, 5) as $row)
            <div class="item-row">
                <div class="field">
                    <label for="item-name-{{ $row }}">Item {{ $row + 1 }}</label>
                    <input id="item-name-{{ $row }}" name="items[{{ $row }}][name]" type="text" value="{{ old("items.$row.name") }}">
                    @error("items.$row.name") <span class="field-error" role="alert">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="item-amount-{{ $row }}">Amount (KES)</label>
                    <input id="item-amount-{{ $row }}" name="items[{{ $row }}][amount]" type="number" step="0.01" min="0" value="{{ old("items.$row.amount") }}">
                    @error("items.$row.amount") <span class="field-error" role="alert">{{ $message }}</span> @enderror
                </div>
                <label class="check">
                    <input type="checkbox" name="items[{{ $row }}][optional]" value="1" @checked(old("items.$row.optional"))>
                    Optional
                </label>
            </div>
        @endforeach

        <div class="actions">
            <button type="submit" class="btn">Save fee structure</button>
            <a href="{{ route('fees.structures.index') }}">Cancel</a>
        </div>
    </form>
@endsection
