<?php

use App\Support\Roles;

it('sends guests to the sign-in page', function () {
    $this->get('/admin/campuses')->assertRedirect('/login');
});

it('forbids roles that are not allowed', function (string $role) {
    $this->actingAs(userWithRole($role))
        ->get('/admin/campuses')
        ->assertForbidden();
})->with([Roles::STUDENT, Roles::TUTOR, Roles::ACCOUNTANT]);

it('allows admins and super admins', function (string $role) {
    $this->actingAs(userWithRole($role))
        ->get('/admin/campuses')
        ->assertOk();
})->with([Roles::ADMIN, Roles::SUPER_ADMIN]);
