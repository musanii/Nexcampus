@extends('layouts.app')
@use('App\Support\Money')

@section('title', 'Fee statement - NexCampus')
@section('eyebrow', $student->programme->name.', year '.$student->year_of_study)
@section('heading', 'Fee statement: '.$student->user->name)

@section('content')
    <section class="stats" aria-label="Fee position">
        <div class="card">
            <div class="stat-label">Invoiced</div>
            <div class="stat-value">{{ Money::format($account->invoicedCents) }}</div>
        </div>
        <div class="card">
            <div class="stat-label">Paid</div>
            <div class="stat-value">{{ Money::format($account->paidCents) }}</div>
        </div>
        <div class="card">
            <div class="stat-label">Balance</div>
            <div class="stat-value">{{ Money::format($account->balanceCents()) }}</div>
            <div>
                @if ($account->isCleared())
                    <span class="badge badge-ok">Cleared</span>
                @else
                    <span class="badge badge-warn">Not cleared</span>
                @endif
                <span class="muted">Clearance needs {{ config('nexcampus.clearance_percent') }}% paid.</span>
            </div>
        </div>
    </section>

    <section class="card" aria-label="Invoices">
        <h2>Invoices</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Number</th>
                        <th>Term</th>
                        <th>Issued</th>
                        <th class="right">Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td>{{ $invoice->number }}</td>
                            <td>{{ $invoice->academic_year }}, semester {{ $invoice->semester }}</td>
                            <td>{{ $invoice->issued_on->format('d M Y') }}</td>
                            <td class="right">{{ Money::format($invoice->total_cents) }}</td>
                            <td>{{ ucfirst($invoice->status->value) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No invoices yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card" aria-label="Payments">
        <h2>Payments</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>Date</th>
                        <th>Method</th>
                        <th class="right">Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td>{{ $payment->receipt_number }}</td>
                            <td>{{ $payment->paid_on->format('d M Y') }}</td>
                            <td>{{ $payment->method->label() }}</td>
                            <td class="right">{{ Money::format($payment->amount_cents) }}</td>
                            <td>{{ ucfirst($payment->status->value) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
