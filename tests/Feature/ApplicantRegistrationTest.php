<?php

use App\Models\Campus;
use App\Models\User;
use App\Support\Roles;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate(Roles::APPLICANT, 'web');
    $this->campus = Campus::factory()->create();
});

function registration(Campus $campus, array $overrides = []): array
{
    return array_merge([
        'name' => 'Amina Applicant',
        'email' => 'amina@example.com',
        'phone' => '0712345678',
        'campus_id' => $campus->id,
        'password' => 'long-enough-1',
        'password_confirmation' => 'long-enough-1',
    ], $overrides);
}

it('shows the registration page and links to it from sign in', function () {
    $this->get('/apply/register')->assertOk()->assertSee('Create your account');
    $this->get('/login')->assertSee('Create an applicant account');
});

it('registers an applicant, signs them in and sends them to their application', function () {
    $this->post('/apply/register', registration($this->campus))
        ->assertRedirect(route('applications.show'));

    $user = User::where('email', 'amina@example.com')->firstOrFail();

    expect($user->hasRole(Roles::APPLICANT))->toBeTrue()
        ->and($user->user_type)->toBe('applicant')
        ->and($user->campus_id)->toBe($this->campus->id)
        ->and($user->status)->toBe('active');

    $this->assertAuthenticatedAs($user);
});

it('rejects a duplicate email, a short password and a mismatch', function (array $overrides, string $field) {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->post('/apply/register', registration($this->campus, $overrides))
        ->assertSessionHasErrors($field);

    $this->assertGuest();
})->with([
    'duplicate email' => [['email' => 'taken@example.com'], 'email'],
    'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
    'mismatch' => [['password_confirmation' => 'different-1'], 'password'],
]);

it('rejects an inactive campus', function () {
    $inactive = Campus::factory()->create(['is_active' => false]);

    $this->post('/apply/register', registration($inactive))
        ->assertSessionHasErrors('campus_id');
});

it('sends an applicant from the dashboard to their application', function () {
    $this->actingAs(applicantIn($this->campus))
        ->get('/')
        ->assertRedirect(route('applications.show'));
});

it('keeps applicants out of staff and fee screens', function () {
    $this->actingAs(applicantIn($this->campus));

    $this->get('/fees/structures')->assertForbidden();
    $this->get('/admissions/applications')->assertForbidden();
    $this->get('/admin/programmes')->assertForbidden();
});

it('sends guests to sign in', function () {
    $this->get('/apply')->assertRedirect('/login');
});
