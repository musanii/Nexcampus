<?php

use App\Models\Campus;
use App\Models\FeeStructure;
use App\Models\Programme;
use App\Support\Roles;

function validStructure(Programme $programme, array $overrides = []): array
{
    return array_merge([
        'programme_id' => $programme->id,
        'academic_year' => '2026/2027',
        'year_of_study' => 1,
        'semester' => 1,
        'name' => 'Year 1 Semester 1',
        'items' => [
            ['name' => 'Tuition', 'amount' => '45000'],
            ['name' => 'Exam fee', 'amount' => '2500.50'],
            ['name' => 'Laundry', 'amount' => '3000', 'optional' => '1'],
            ['name' => '', 'amount' => ''],
        ],
    ], $overrides);
}

it('lets an accountant create a fee structure with its items', function () {
    $campus = Campus::factory()->create();
    $programme = Programme::factory()->for($campus)->create();

    $this->actingAs(userWithRole(Roles::ACCOUNTANT, ['campus_id' => $campus->id]))
        ->post('/fees/structures', validStructure($programme))
        ->assertRedirect();

    $structure = FeeStructure::with('items')->firstOrFail();

    expect($structure->campus_id)->toBe($campus->id)
        ->and($structure->items)->toHaveCount(3)
        ->and($structure->items->firstWhere('name', 'Exam fee')->amount_cents)->toBe(250050)
        ->and($structure->items->firstWhere('name', 'Laundry')->is_optional)->toBeTrue()
        ->and($structure->mandatoryTotalCents())->toBe(4750050);
});

it('rejects a second structure for the same programme, year and semester', function () {
    $campus = Campus::factory()->create();
    $programme = Programme::factory()->for($campus)->create();
    feeStructureFor($campus, $programme, [['Tuition', 100, false]]);

    $this->actingAs(userWithRole(Roles::ACCOUNTANT, ['campus_id' => $campus->id]))
        ->post('/fees/structures', validStructure($programme))
        ->assertSessionHasErrors('semester');

    expect(FeeStructure::count())->toBe(1);
});

it('needs at least one fee item', function () {
    $campus = Campus::factory()->create();
    $programme = Programme::factory()->for($campus)->create();

    $this->actingAs(userWithRole(Roles::ACCOUNTANT, ['campus_id' => $campus->id]))
        ->post('/fees/structures', validStructure($programme, ['items' => [['name' => '', 'amount' => '']]]))
        ->assertSessionHasErrors('items');
});

it('rejects a malformed academic year and a zero amount', function () {
    $campus = Campus::factory()->create();
    $programme = Programme::factory()->for($campus)->create();

    $this->actingAs(userWithRole(Roles::ACCOUNTANT, ['campus_id' => $campus->id]))
        ->post('/fees/structures', validStructure($programme, [
            'academic_year' => '2026',
            'items' => [['name' => 'Tuition', 'amount' => '0']],
        ]))
        ->assertSessionHasErrors(['academic_year', 'items.0.amount']);
});

it('does not find programmes from another campus', function () {
    $campus = Campus::factory()->create();
    $otherProgramme = Programme::factory()->for(Campus::factory()->create())->create();

    $this->actingAs(userWithRole(Roles::ACCOUNTANT, ['campus_id' => $campus->id]))
        ->post('/fees/structures', validStructure($otherProgramme))
        ->assertNotFound();

    expect(FeeStructure::withoutGlobalScopes()->count())->toBe(0);
});

it('keeps fee management away from students and tutors', function (string $role) {
    $this->actingAs(userWithRole($role))
        ->get('/fees/structures')
        ->assertForbidden();
})->with([Roles::STUDENT, Roles::TUTOR, Roles::LIBRARIAN]);

it('lists structures and shows one with its totals', function () {
    $campus = Campus::factory()->create();
    $programme = Programme::factory()->for($campus)->create();
    $structure = feeStructureFor($campus, $programme, [['Tuition', 4500000, false], ['Laundry', 300000, true]], ['name' => 'Y1 S1']);
    studentIn($campus, [], $programme);

    $accountant = userWithRole(Roles::ACCOUNTANT, ['campus_id' => $campus->id]);

    $this->actingAs($accountant)->get('/fees/structures')->assertOk()->assertSee('Y1 S1');

    $this->get(route('fees.structures.show', $structure))
        ->assertOk()
        ->assertSee('KES 45,000.00')
        ->assertSee('Laundry');
});
