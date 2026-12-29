@extends('layouts.app')
@use('App\Support\Money')

@section('title', 'Payments - NexCampus')
@section('eyebrow', 'Fee management')
@section('heading', 'Payments')

@section('content')
    <div class="actions">
        <a class="btn" href="{{ route('fees.payments.create') }}">Record a payment</a>
    </div>

    @error('payment')
        <div class="field-error" role="alert">{{ $message }}</div>
    @enderror
    @error('reason')
        <div class="field-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="card" aria-label="Payments">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>Student</th>
                        <th>Date</th>
                        <th>Method</th>
                        <th>Reference</th>
                        <th class="right">Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td>{{ $payment->receipt_number }}</td>
                            <td><a href="{{ route('fees.statements.show', $payment->student) }}">{{ $payment->student->user->name }}</a></td>
                            <td>{{ $payment->paid_on->format('d M Y') }}</td>
                            <td>{{ $payment->method->label() }}</td>
                            <td>{{ $payment->reference ?? '-' }}</td>
                            <td class="right">{{ Money::format($payment->amount_cents) }}</td>
                            <td>
                                @if ($payment->status === \App\Enums\PaymentStatus::Posted)
                                    <form method="POST" action="{{ route('fees.payments.reverse', $payment) }}" class="inline-form">
                                        @csrf
                                        <span class="badge badge-ok">Posted</span>
                                        <label class="muted" for="reason-{{ $payment->id }}">Reason</label>
                                        <input id="reason-{{ $payment->id }}" name="reason" type="text" required>
                                        <button type="submit" class="btn btn-small btn-ghost">Reverse</button>
                                    </form>
                                @else
                                    <span class="badge badge-bad">Reversed</span>
                                    <span class="muted">{{ $payment->reversal_reason }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">No payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['paginator' => $payments])
    </section>
@endsection
