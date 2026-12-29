<?php

use App\Models\Campus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\FeeAccount;

beforeEach(function () {
    $this->campus = Campus::factory()->create();
    $this->student = studentIn($this->campus);
});

function invoiceFor($test, int $cents, bool $cancelled = false): void
{
    $factory = Invoice::factory()->for($test->campus)->for($test->student);

    ($cancelled ? $factory->cancelled() : $factory)->create(['total_cents' => $cents]);
}

it('works out invoiced, paid and balance', function () {
    invoiceFor($this, 4750000);
    Payment::factory()->for($this->campus)->for($this->student)->create(['amount_cents' => 1000000]);

    $account = FeeAccount::for($this->student);

    expect($account->invoicedCents)->toBe(4750000)
        ->and($account->paidCents)->toBe(1000000)
        ->and($account->balanceCents())->toBe(3750000);
});

it('ignores cancelled invoices and reversed payments', function () {
    invoiceFor($this, 4750000);
    invoiceFor($this, 999999, cancelled: true);
    Payment::factory()->for($this->campus)->for($this->student)->create(['amount_cents' => 1000000]);
    Payment::factory()->reversed()->for($this->campus)->for($this->student)->create(['amount_cents' => 777777]);

    $account = FeeAccount::for($this->student);

    expect($account->invoicedCents)->toBe(4750000)
        ->and($account->paidCents)->toBe(1000000);
});

it('is cleared only when the full amount is paid by default', function () {
    invoiceFor($this, 1000000);

    Payment::factory()->for($this->campus)->for($this->student)->create(['amount_cents' => 999999]);
    expect(FeeAccount::for($this->student)->isCleared())->toBeFalse();

    Payment::factory()->for($this->campus)->for($this->student)->create(['amount_cents' => 1]);
    expect(FeeAccount::for($this->student)->isCleared())->toBeTrue();
});

it('follows the clearance percentage the college sets', function () {
    config(['nexcampus.clearance_percent' => 60]);
    invoiceFor($this, 1000000);

    Payment::factory()->for($this->campus)->for($this->student)->create(['amount_cents' => 599999]);
    expect(FeeAccount::for($this->student)->isCleared())->toBeFalse();

    Payment::factory()->for($this->campus)->for($this->student)->create(['amount_cents' => 1]);
    expect(FeeAccount::for($this->student)->isCleared())->toBeTrue();
});

it('treats a student with nothing invoiced as cleared', function () {
    expect(FeeAccount::for($this->student)->isCleared())->toBeTrue();
});

it('shows a credit as a negative balance', function () {
    invoiceFor($this, 100000);
    Payment::factory()->for($this->campus)->for($this->student)->create(['amount_cents' => 150000]);

    expect(FeeAccount::for($this->student)->balanceCents())->toBe(-50000);
});
