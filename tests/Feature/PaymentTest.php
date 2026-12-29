<?php

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Campus;
use App\Models\Payment;
use App\Support\FeeAccount;
use App\Support\Roles;

beforeEach(function () {
    $this->campus = Campus::factory()->create(['code' => 'MAIN']);
    $this->student = studentIn($this->campus);
    $this->accountant = userWithRole(Roles::ACCOUNTANT, ['campus_id' => $this->campus->id]);
});

function paymentData(string $admissionNo, array $overrides = []): array
{
    return array_merge([
        'admission_no' => $admissionNo,
        'amount' => '15000',
        'method' => 'mpesa',
        'reference' => 'SLK12ABC34',
        'paid_on' => now()->toDateString(),
    ], $overrides);
}

it('records a payment and gives it a receipt number', function () {
    $this->actingAs($this->accountant)
        ->post('/fees/payments', paymentData($this->student->user->reference_no))
        ->assertRedirect(route('fees.payments.index'))
        ->assertSessionHas('status', 'Payment recorded. Receipt MAIN-RCT-000001.');

    $payment = Payment::firstOrFail();

    expect($payment->amount_cents)->toBe(1500000)
        ->and($payment->method)->toBe(PaymentMethod::Mpesa)
        ->and($payment->status)->toBe(PaymentStatus::Posted)
        ->and($payment->student_id)->toBe($this->student->id)
        ->and($payment->recorded_by)->toBe($this->accountant->id);
});

it('numbers receipts one after another', function () {
    $this->actingAs($this->accountant);

    $this->post('/fees/payments', paymentData($this->student->user->reference_no));
    $this->post('/fees/payments', paymentData($this->student->user->reference_no, ['reference' => 'SLK99ZZZ99']));

    expect(Payment::orderBy('id')->pluck('receipt_number')->all())->toBe(['MAIN-RCT-000001', 'MAIN-RCT-000002']);
});

it('rejects a reference that was already recorded', function () {
    $this->actingAs($this->accountant);
    $this->post('/fees/payments', paymentData($this->student->user->reference_no));

    $this->post('/fees/payments', paymentData($this->student->user->reference_no))
        ->assertSessionHasErrors('reference');

    expect(Payment::count())->toBe(1);
});

it('allows several cash payments without a reference', function () {
    $this->actingAs($this->accountant);

    $this->post('/fees/payments', paymentData($this->student->user->reference_no, ['method' => 'cash', 'reference' => '']));
    $this->post('/fees/payments', paymentData($this->student->user->reference_no, ['method' => 'cash', 'reference' => '']));

    expect(Payment::count())->toBe(2);
});

it('needs a reference for bank and M-Pesa payments', function (string $method) {
    $this->actingAs($this->accountant)
        ->post('/fees/payments', paymentData($this->student->user->reference_no, ['method' => $method, 'reference' => '']))
        ->assertSessionHasErrors('reference');
})->with(['bank', 'mpesa']);

it('rejects an unknown admission number', function () {
    $this->actingAs($this->accountant)
        ->post('/fees/payments', paymentData('ADM/000000'))
        ->assertSessionHasErrors('admission_no');
});

it('does not take payments for students at another campus', function () {
    $other = studentIn(Campus::factory()->create());

    $this->actingAs($this->accountant)
        ->post('/fees/payments', paymentData($other->user->reference_no))
        ->assertSessionHasErrors('admission_no');

    expect(Payment::withoutGlobalScopes()->count())->toBe(0);
});

it('rejects a zero amount and a future date', function () {
    $this->actingAs($this->accountant)
        ->post('/fees/payments', paymentData($this->student->user->reference_no, [
            'amount' => '0',
            'paid_on' => now()->addDay()->toDateString(),
        ]))
        ->assertSessionHasErrors(['amount', 'paid_on']);
});

it('reverses a payment with a reason and takes it out of the balance', function () {
    $payment = Payment::factory()->for($this->campus)->for($this->student)->create(['amount_cents' => 500000]);

    expect(FeeAccount::for($this->student)->paidCents)->toBe(500000);

    $this->actingAs($this->accountant)
        ->post(route('fees.payments.reverse', $payment), ['reason' => 'Wrong student'])
        ->assertSessionHas('status');

    $payment->refresh();

    expect($payment->status)->toBe(PaymentStatus::Reversed)
        ->and($payment->reversal_reason)->toBe('Wrong student')
        ->and($payment->reversed_by)->toBe($this->accountant->id)
        ->and(FeeAccount::for($this->student)->paidCents)->toBe(0);
});

it('needs a reason to reverse a payment', function () {
    $payment = Payment::factory()->for($this->campus)->for($this->student)->create();

    $this->actingAs($this->accountant)
        ->post(route('fees.payments.reverse', $payment), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    expect($payment->fresh()->status)->toBe(PaymentStatus::Posted);
});

it('does not reverse a payment twice', function () {
    $payment = Payment::factory()->reversed()->for($this->campus)->for($this->student)->create();

    $this->actingAs($this->accountant)
        ->post(route('fees.payments.reverse', $payment), ['reason' => 'Again'])
        ->assertSessionHasErrors('payment');
});

it('keeps students out of payment screens', function () {
    $this->actingAs($this->student->user)
        ->post('/fees/payments', paymentData($this->student->user->reference_no))
        ->assertForbidden();

    expect(Payment::count())->toBe(0);
});

it('lists payments with their receipts', function () {
    Payment::factory()->for($this->campus)->for($this->student)->create([
        'receipt_number' => 'MAIN-RCT-000042',
        'amount_cents' => 1500000,
    ]);

    $this->actingAs($this->accountant)
        ->get('/fees/payments')
        ->assertOk()
        ->assertSee('MAIN-RCT-000042')
        ->assertSee('KES 15,000.00');
});
