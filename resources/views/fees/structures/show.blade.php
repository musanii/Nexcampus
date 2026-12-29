@extends('layouts.app')
@use('App\Support\Money')

@section('title', $structure->name.' - NexCampus')
@section('eyebrow', $structure->programme->name.' - '.$structure->academic_year)
@section('heading', $structure->name)

@section('content')
    <section class="stats" aria-label="Summary">
        <div class="card">
            <div class="stat-label">Charged to each student</div>
            <div class="stat-value">{{ Money::format($structure->mandatoryTotalCents()) }}</div>
        </div>
        <div class="card">
            <div class="stat-label">Eligible students</div>
            <div class="stat-value">{{ $eligibleStudents }}</div>
        </div>
        <div class="card">
            <div class="stat-label">Invoices issued</div>
            <div class="stat-value">{{ $invoiceCount }}</div>
        </div>
    </section>

    <section class="card" aria-label="Fee items">
        <h2>Fee items</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="right">Amount</th>
                        <th>Type</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($structure->items as $item)
                        <tr>
                            <td>{{ $item->name }}</td>
                            <td class="right">{{ Money::format($item->amount_cents) }}</td>
                            <td>
                                @if ($item->is_optional)
                                    <span class="badge badge-info">Optional</span>
                                @else
                                    <span class="badge badge-ok">Compulsory</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card" aria-label="Issue invoices">
        <h2>Issue invoices</h2>
        <p class="muted">Invoices the compulsory items to every active student in year {{ $structure->year_of_study }} of this programme who has not been invoiced for this structure. It is safe to run again.</p>
        @error('invoices') <span class="field-error" role="alert">{{ $message }}</span> @enderror
        <form method="POST" action="{{ route('fees.invoices.store', $structure) }}">
            @csrf
            <button type="submit" class="btn">Issue invoices</button>
        </form>
    </section>
@endsection
