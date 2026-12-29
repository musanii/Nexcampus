@extends('layouts.app')
@use('App\Support\Money')

@section('title', 'Invoices - NexCampus')
@section('eyebrow', 'Fee management')
@section('heading', 'Invoices')

@section('content')
    <section class="card" aria-label="Invoices">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Number</th>
                        <th>Student</th>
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
                            <td><a href="{{ route('fees.statements.show', $invoice->student) }}">{{ $invoice->student->user->name }}</a></td>
                            <td>{{ $invoice->academic_year }}, semester {{ $invoice->semester }}</td>
                            <td>{{ $invoice->issued_on->format('d M Y') }}</td>
                            <td class="right">{{ Money::format($invoice->total_cents) }}</td>
                            <td>
                                @if ($invoice->status === \App\Enums\InvoiceStatus::Issued)
                                    <span class="badge badge-ok">Issued</span>
                                @else
                                    <span class="badge badge-bad">Cancelled</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No invoices yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['paginator' => $invoices])
    </section>
@endsection
