<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Models\Student;
use App\Support\Money;
use App\Support\PaymentRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(): View
    {
        return view('fees.payments.index', [
            'payments' => Payment::with('student.user')->latest('id')->simplePaginate(25),
        ]);
    }

    public function create(): View
    {
        return view('fees.payments.create', [
            'methods' => PaymentMethod::cases(),
        ]);
    }

    public function store(Request $request, PaymentRecorder $recorder): RedirectResponse
    {
        $data = $request->validate([
            'admission_no' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:60'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $method = PaymentMethod::from($data['method']);
        $reference = filled($data['reference'] ?? null) ? trim($data['reference']) : null;

        if ($method->needsReference() && $reference === null) {
            throw ValidationException::withMessages([
                'reference' => 'Enter the bank or M-Pesa reference for this payment.',
            ]);
        }

        $student = Student::whereHas('user', fn ($query) => $query->where('reference_no', $data['admission_no']))->first();

        if ($student === null) {
            throw ValidationException::withMessages([
                'admission_no' => 'No student at this campus has that admission number.',
            ]);
        }

        // References are unique across every campus, so look past the campus filter.
        $duplicate = $reference !== null && Payment::withoutGlobalScopes()
            ->where('method', $method)
            ->where('reference', $reference)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'reference' => 'This reference has already been recorded.',
            ]);
        }

        $payment = $recorder->record(
            $student,
            Money::toCents($data['amount']),
            $method,
            $reference,
            $data['paid_on'],
            $request->user(),
        );

        return redirect()
            ->route('fees.payments.index')
            ->with('status', "Payment recorded. Receipt {$payment->receipt_number}.");
    }

    public function reverse(Request $request, Payment $payment, PaymentRecorder $recorder): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        if (! $recorder->reverse($payment, $request->user(), $data['reason'])) {
            return back()->withErrors(['payment' => 'This payment has already been reversed.']);
        }

        return back()->with('status', "Receipt {$payment->receipt_number} reversed.");
    }
}
