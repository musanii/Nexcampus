<?php

use App\Enums\InvoiceStatus;
use App\Models\Campus;
use App\Models\Invoice;
use App\Models\Programme;
use App\Support\Roles;

it('invoices every matching active student the compulsory items only', function () {
    $campus = Campus::factory()->create();
    $programme = Programme::factory()->for($campus)->create();
    $structure = feeStructureFor($campus, $programme, [
        ['Tuition', 4500000, false],
        ['Exam fee', 250000, false],
        ['Laundry', 300000, true],
    ]);

    studentIn($campus, [], $programme);
    studentIn($campus, [], $programme);

    $this->actingAs(userWithRole(Roles::ACCOUNTANT, ['campus_id' => $campus->id]))
        ->post(route('fees.invoices.store', $structure))
        ->assertRedirect(route('fees.structures.show', $structure));

    $invoices = Invoice::with('items')->get();

    expect($invoices)->toHaveCount(2)
        ->and($invoices->pluck('total_cents')->unique()->all())->toBe([4750000])
        ->and($invoices->first()->items)->toHaveCount(2)
        ->and($invoices->first()->status)->toBe(InvoiceStatus::Issued)
        ->and($invoices->pluck('number')->unique())->toHaveCount(2);
});

it('skips students who are in another year, another programme or not active', function () {
    $campus = Campus::factory()->create();
    $programme = Programme::factory()->for($campus)->create();
    $structure = feeStructureFor($campus, $programme, [['Tuition', 100000, false]]);

    studentIn($campus, ['year_of_study' => 2], $programme);
    studentIn($campus, ['status' => 'suspended'], $programme);
    studentIn($campus);
    $eligible = studentIn($campus, [], $programme);

    $this->actingAs(userWithRole(Roles::ACCOUNTANT, ['campus_id' => $campus->id]))
        ->post(route('fees.invoices.store', $structure));

    expect(Invoice::count())->toBe(1)
        ->and(Invoice::first()->student_id)->toBe($eligible->id);
});

it('is safe to run twice', function () {
    $campus = Campus::factory()->create();
    $programme = Programme::factory()->for($campus)->create();
    $structure = feeStructureFor($campus, $programme, [['Tuition', 100000, false]]);
    studentIn($campus, [], $programme);

    $accountant = userWithRole(Roles::ACCOUNTANT, ['campus_id' => $campus->id]);

    $this->actingAs($accountant)->post(route('fees.invoices.store', $structure));
    $this->post(route('fees.invoices.store', $structure))
        ->assertSessionHas('status', '0 invoices issued, 1 students already had one.');

    expect(Invoice::count())->toBe(1);
});

it('never invoices students at another campus', function () {
    $campus = Campus::factory()->create();
    $other = Campus::factory()->create();
    $programme = Programme::factory()->for($campus)->create();
    $structure = feeStructureFor($campus, $programme, [['Tuition', 100000, false]]);

    studentIn($other);
    studentIn($campus, [], $programme);

    $this->actingAs(userWithRole(Roles::ACCOUNTANT, ['campus_id' => $campus->id]))
        ->post(route('fees.invoices.store', $structure));

    expect(Invoice::withoutGlobalScopes()->count())->toBe(1);
});

it('will not issue invoices from a structure with only optional items', function () {
    $campus = Campus::factory()->create();
    $programme = Programme::factory()->for($campus)->create();
    $structure = feeStructureFor($campus, $programme, [['Laundry', 100000, true]]);
    studentIn($campus, [], $programme);

    $this->actingAs(userWithRole(Roles::ACCOUNTANT, ['campus_id' => $campus->id]))
        ->from(route('fees.structures.show', $structure))
        ->post(route('fees.invoices.store', $structure))
        ->assertSessionHasErrors('invoices');

    expect(Invoice::count())->toBe(0);
});

it('hides another campus structure from an accountant', function () {
    $campus = Campus::factory()->create();
    $structure = feeStructureFor(
        $other = Campus::factory()->create(),
        Programme::factory()->for($other)->create(),
        [['Tuition', 100000, false]],
    );

    $this->actingAs(userWithRole(Roles::ACCOUNTANT, ['campus_id' => $campus->id]))
        ->post(route('fees.invoices.store', $structure))
        ->assertNotFound();
});

it('lists invoices', function () {
    $campus = Campus::factory()->create();
    $student = studentIn($campus);
    Invoice::factory()->for($campus)->for($student)->create(['number' => 'MAIN-INV-000001', 'total_cents' => 4750000]);

    $this->actingAs(userWithRole(Roles::ACCOUNTANT, ['campus_id' => $campus->id]))
        ->get('/fees/invoices')
        ->assertOk()
        ->assertSee('MAIN-INV-000001')
        ->assertSee('KES 47,500.00');
});
