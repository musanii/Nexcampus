<?php

use App\Models\Campus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\Roles;

beforeEach(function () {
    $this->campus = Campus::factory()->create();
    $this->student = studentIn($this->campus);

    Invoice::factory()->for($this->campus)->for($this->student)->create([
        'number' => 'MAIN-INV-000007',
        'total_cents' => 4750000,
    ]);
    Payment::factory()->for($this->campus)->for($this->student)->create([
        'receipt_number' => 'MAIN-RCT-000009',
        'amount_cents' => 1000000,
    ]);
});

it('shows a student their own statement', function () {
    $this->actingAs($this->student->user)
        ->get('/my/fees')
        ->assertOk()
        ->assertSee('MAIN-INV-000007')
        ->assertSee('MAIN-RCT-000009')
        ->assertSee('KES 37,500.00')
        ->assertSee('Not cleared');
});

it('shows the fee balance on the student dashboard', function () {
    $this->actingAs($this->student->user)
        ->get('/')
        ->assertOk()
        ->assertSee('Fee balance')
        ->assertSee('KES 37,500.00');
});

it('does not show a fee card to staff', function () {
    $this->actingAs(userWithRole(Roles::ACCOUNTANT, ['campus_id' => $this->campus->id]))
        ->get('/')
        ->assertOk()
        ->assertDontSee('Fee balance');
});

it('lets an accountant open any statement at their campus', function () {
    $this->actingAs(userWithRole(Roles::ACCOUNTANT, ['campus_id' => $this->campus->id]))
        ->get(route('fees.statements.show', $this->student))
        ->assertOk()
        ->assertSee($this->student->user->name)
        ->assertSee('MAIN-INV-000007');
});

it('hides statements from another campus', function () {
    $outsider = userWithRole(Roles::ACCOUNTANT, ['campus_id' => Campus::factory()->create()->id]);

    $this->actingAs($outsider)
        ->get(route('fees.statements.show', $this->student))
        ->assertNotFound();
});

it('keeps students out of the staff statement route', function () {
    $other = studentIn($this->campus);

    $this->actingAs($other->user)
        ->get(route('fees.statements.show', $this->student))
        ->assertForbidden();
});

it('returns not found for a super admin without a student record', function () {
    $this->actingAs(userWithRole(Roles::SUPER_ADMIN, ['campus_id' => $this->campus->id]))
        ->get('/my/fees')
        ->assertNotFound();
});

it('sends guests to sign in', function () {
    $this->get('/my/fees')->assertRedirect('/login');
});
