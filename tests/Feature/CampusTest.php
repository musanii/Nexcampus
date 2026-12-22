<?php

use App\Models\Campus;
use App\Support\Roles;

it('lets an admin add a campus and uppercases its code', function () {
    $this->actingAs(userWithRole(Roles::ADMIN))
        ->post('/admin/campuses', ['name' => 'Nakuru Campus', 'code' => 'nkr'])
        ->assertRedirect(route('campuses.index'))
        ->assertSessionHas('status', 'Campus added.');

    $this->assertDatabaseHas('campuses', ['name' => 'Nakuru Campus', 'code' => 'NKR']);
});

it('rejects a duplicate campus code', function () {
    $admin = userWithRole(Roles::ADMIN);
    $existing = Campus::factory()->create(['code' => 'MAIN']);

    $this->actingAs($admin)
        ->post('/admin/campuses', ['name' => 'Another', 'code' => 'main'])
        ->assertSessionHasErrors('code');

    expect(Campus::where('code', 'MAIN')->count())->toBe(1)
        ->and($existing->exists)->toBeTrue();
});

it('requires a campus name', function () {
    $this->actingAs(userWithRole(Roles::ADMIN))
        ->post('/admin/campuses', ['code' => 'XYZ'])
        ->assertSessionHasErrors('name');
});

it('stops a student adding a campus', function () {
    $this->actingAs(userWithRole(Roles::STUDENT))
        ->post('/admin/campuses', ['name' => 'Sneaky', 'code' => 'SNK'])
        ->assertForbidden();

    $this->assertDatabaseMissing('campuses', ['code' => 'SNK']);
});

it('lists the campuses', function () {
    Campus::factory()->create(['name' => 'Main Campus', 'code' => 'MAIN']);

    $this->actingAs(userWithRole(Roles::ADMIN))
        ->get('/admin/campuses')
        ->assertOk()
        ->assertSee('Main Campus')
        ->assertSee('MAIN');
});
