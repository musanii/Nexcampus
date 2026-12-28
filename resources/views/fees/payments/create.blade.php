@extends('layouts.app')

@section('title', 'Record a payment - NexCampus')
@section('eyebrow', 'Fee management')
@section('heading', 'Record a payment')

@section('content')
    <form method="POST" action="{{ route('fees.payments.store') }}" class="card">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="admission_no">Admission number</label>
                <input id="admission_no" name="admission_no" type="text" value="{{ old('admission_no') }}" required>
                @error('admission_no') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="amount">Amount (KES)</label>
                <input id="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}" required>
                @error('amount') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="method">Method</label>
                <select id="method" name="method" required>
                    @foreach ($methods as $method)
                        <option value="{{ $method->value }}" @selected(old('method') === $method->value)>{{ $method->label() }}</option>
                    @endforeach
                </select>
                @error('method') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="reference">Bank or M-Pesa reference</label>
                <input id="reference" name="reference" type="text" value="{{ old('reference') }}">
                @error('reference') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="paid_on">Date paid</label>
                <input id="paid_on" name="paid_on" type="date" value="{{ old('paid_on', now()->toDateString()) }}" required>
                @error('paid_on') <span class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="actions">
            <button type="submit" class="btn">Record payment</button>
            <a href="{{ route('fees.payments.index') }}">Cancel</a>
        </div>
    </form>
@endsection
