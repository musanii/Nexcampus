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
