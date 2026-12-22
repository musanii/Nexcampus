<?php

use App\Models\User;
use App\Support\Roles;

it('shows the sign-in page', function () {
    $this->get('/login')->assertOk()->assertSee('Sign in');
});

it('signs in with an email address', function () {
    $user = userWithRole(Roles::STUDENT, ['email' => 'a@example.com']);

    $this->post('/login', ['login' => 'a@example.com', 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('signs in with an admission number', function () {
    $user = userWithRole(Roles::STUDENT, ['reference_no' => 'SLM/2026/0001']);

    $this->post('/login', ['login' => 'SLM/2026/0001', 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('rejects a wrong password', function () {
    userWithRole(Roles::STUDENT, ['email' => 'a@example.com']);

    $this->from('/login')
        ->post('/login', ['login' => 'a@example.com', 'password' => 'wrong'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('refuses accounts that are not active', function (string $status) {
    userWithRole(Roles::STUDENT, ['email' => 'a@example.com', 'status' => $status]);

    $this->post('/login', ['login' => 'a@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('login');

    $this->assertGuest();
})->with(['suspended', 'inactive']);

it('throttles repeated sign-in attempts', function () {
    userWithRole(Roles::STUDENT, ['email' => 'a@example.com']);

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['login' => 'a@example.com', 'password' => 'wrong']);
    }

    $this->post('/login', ['login' => 'a@example.com', 'password' => 'password'])
        ->assertStatus(429);
});

it('shows the dashboard to a signed-in user and signs them out', function () {
    $user = userWithRole(Roles::STUDENT, ['name' => 'Jane Doe']);

    $this->actingAs($user)->get('/')->assertOk()->assertSee('Jane Doe');

    $this->post('/logout')->assertRedirect(route('login'));

    $this->assertGuest();
});

it('keeps the password out of the user payload', function () {
    $user = User::factory()->create();

    expect($user->toArray())->not->toHaveKeys(['password', 'remember_token']);
});
