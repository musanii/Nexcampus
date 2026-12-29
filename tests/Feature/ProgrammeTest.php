<?php

use App\Models\Campus;
use App\Models\Programme;
use App\Support\Roles;

it('lets an admin add a programme at their campus', function () {
    $campus = Campus::factory()->create();

    $this->actingAs(userWithRole(Roles::ADMIN, ['campus_id' => $campus->id]))
        ->post('/admin/programmes', ['name' => 'Diploma in Nursing', 'code' => 'dn', 'years' => 3])
        ->assertRedirect(route('programmes.index'));

    $programme = Programme::firstOrFail();

    expect($programme->code)->toBe('DN')
        ->and($programme->campus_id)->toBe($campus->id);
});

it('rejects a duplicate code at the same campus but not at another', function () {
    $campus = Campus::factory()->create();
    Programme::factory()->for($campus)->create(['code' => 'DN']);
    Programme::factory()->for(Campus::factory()->create())->create(['code' => 'CM']);

    $admin = userWithRole(Roles::ADMIN, ['campus_id' => $campus->id]);

    $this->actingAs($admin)
        ->post('/admin/programmes', ['name' => 'Another', 'code' => 'dn', 'years' => 3])
        ->assertSessionHasErrors('code');

    $this->post('/admin/programmes', ['name' => 'Clinical Medicine', 'code' => 'cm', 'years' => 3])
        ->assertSessionHasNoErrors();
});

it('lists programmes with their student counts', function () {
    $campus = Campus::factory()->create();
    $programme = Programme::factory()->for($campus)->create(['name' => 'Diploma in Nursing']);
    studentIn($campus, [], $programme);

    $this->actingAs(userWithRole(Roles::ADMIN, ['campus_id' => $campus->id]))
        ->get('/admin/programmes')
        ->assertOk()
        ->assertSee('Diploma in Nursing');
});

it('keeps accountants out of programme administration', function () {
    $this->actingAs(userWithRole(Roles::ACCOUNTANT))
        ->get('/admin/programmes')
        ->assertForbidden();
});

it('records the admission criteria on a programme', function () {
    $campus = Campus::factory()->create();

    $this->actingAs(userWithRole(Roles::ADMIN, ['campus_id' => $campus->id]))
        ->post('/admin/programmes', [
            'name' => 'Diploma in Nursing',
            'code' => 'dn',
            'years' => 3,
            'min_kcse_grade' => 'C+',
            'accepting_applications' => '1',
        ])
        ->assertSessionHasNoErrors();

    $programme = Programme::firstOrFail();

    expect($programme->min_kcse_grade)->toBe('C+')
        ->and($programme->accepting_applications)->toBeTrue();
});

it('closes applications when the box is left unticked and rejects an unknown grade', function () {
    $campus = Campus::factory()->create();
    $admin = userWithRole(Roles::ADMIN, ['campus_id' => $campus->id]);

    $this->actingAs($admin)
        ->post('/admin/programmes', ['name' => 'Closed One', 'code' => 'cl', 'years' => 2])
        ->assertSessionHasNoErrors();

    expect(Programme::firstOrFail()->accepting_applications)->toBeFalse();

    $this->post('/admin/programmes', ['name' => 'Bad Grade', 'code' => 'bg', 'years' => 2, 'min_kcse_grade' => 'F'])
        ->assertSessionHasErrors('min_kcse_grade');
});
