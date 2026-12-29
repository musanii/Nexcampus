<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Campus;
use App\Models\Programme;
use App\Support\Roles;

beforeEach(function () {
    $this->campus = Campus::factory()->create();
    $this->programme = Programme::factory()->for($this->campus)->create(['min_kcse_grade' => 'C']);
    $this->officer = userWithRole(Roles::ADMISSIONS_OFFICER, ['campus_id' => $this->campus->id]);
});

function applicationWith($test, ApplicationStatus $status = ApplicationStatus::Submitted, array $attributes = []): Application
{
    return Application::factory()
        ->for($test->campus)
        ->for($test->programme)
        ->for(applicantIn($test->campus))
        ->withStatus($status)
        ->create($attributes);
}

it('lets admissions officers and admins in, and keeps everyone else out', function (string $role, int $status) {
    $this->actingAs(userWithRole($role, ['campus_id' => $this->campus->id]))
        ->get('/admissions/applications')
        ->assertStatus($status);
})->with([
    [Roles::ADMISSIONS_OFFICER, 200],
    [Roles::ADMIN, 200],
    [Roles::ACCOUNTANT, 403],
    [Roles::TUTOR, 403],
    [Roles::STUDENT, 403],
    [Roles::APPLICANT, 403],
]);

it('lists submitted applications but not drafts', function () {
    applicationWith($this, ApplicationStatus::Submitted);
    Application::factory()->for($this->campus)->for($this->programme)->for(applicantIn($this->campus, ['name' => 'Draft Person']))->create();

    $response = $this->actingAs($this->officer)->get('/admissions/applications')->assertOk();

    expect(Application::count())->toBe(2);
    $response->assertDontSee('Draft Person');
});

it('filters by status and programme', function () {
    $submitted = applicationWith($this, ApplicationStatus::Submitted);
    $shortlisted = applicationWith($this, ApplicationStatus::Shortlisted);

    $this->actingAs($this->officer)
        ->get('/admissions/applications?status=shortlisted')
        ->assertSee($shortlisted->user->name)
        ->assertDontSee($submitted->user->name);

    $otherProgramme = Programme::factory()->for($this->campus)->create();

    $this->get('/admissions/applications?programme_id='.$otherProgramme->id)
        ->assertDontSee($submitted->user->name);
});

it('shows whether the applicant meets the programme minimum', function (string $grade, string $expected) {
    $application = applicationWith($this, ApplicationStatus::Submitted, ['kcse_grade' => $grade]);

    $this->actingAs($this->officer)
        ->get(route('admissions.show', $application))
        ->assertOk()
        ->assertSee($expected);
})->with([
    ['B', 'Meets the minimum'],
    ['D', 'Below the minimum'],
]);

it('says so when a programme sets no minimum', function () {
    $programme = Programme::factory()->for($this->campus)->create(['min_kcse_grade' => null]);
    $application = Application::factory()->for($this->campus)->for($programme)->for(applicantIn($this->campus))->submitted()->create();

    $this->actingAs($this->officer)
        ->get(route('admissions.show', $application))
        ->assertSee('No minimum set');
});

it('shortlists a submitted application', function () {
    $application = applicationWith($this);

    $this->actingAs($this->officer)
        ->post(route('admissions.shortlist', $application))
        ->assertSessionHas('status', 'Application shortlisted.');

    expect($application->fresh()->status)->toBe(ApplicationStatus::Shortlisted);
});

it('holds an application until the application fee is recorded', function () {
    $application = applicationWith($this, ApplicationStatus::Submitted, ['fee_cents' => 50000]);

    $this->actingAs($this->officer)
        ->post(route('admissions.shortlist', $application))
        ->assertSessionHasErrors('action');

    $this->post(route('admissions.accept', $application))->assertSessionHasErrors('action');

    $this->post(route('admissions.fee', $application), ['fee_reference' => 'SLK123FEE'])
        ->assertSessionHas('status', 'Application fee recorded.');

    $application->refresh();

    expect($application->fee_paid_at)->not->toBeNull()
        ->and($application->fee_reference)->toBe('SLK123FEE')
        ->and($application->isFeeOutstanding())->toBeFalse();

    $this->post(route('admissions.shortlist', $application))->assertSessionHasNoErrors();

    expect($application->fresh()->status)->toBe(ApplicationStatus::Shortlisted);
});

it('needs a reference to record the fee and ignores applications with no fee due', function () {
    $owing = applicationWith($this, ApplicationStatus::Submitted, ['fee_cents' => 50000]);
    $free = applicationWith($this);

    $this->actingAs($this->officer)
        ->post(route('admissions.fee', $owing), ['fee_reference' => ''])
        ->assertSessionHasErrors('fee_reference');

    $this->post(route('admissions.fee', $free), ['fee_reference' => 'X1'])
        ->assertSessionHasErrors('action');
});

it('accepts an application and records who decided', function () {
    $application = applicationWith($this, ApplicationStatus::Shortlisted);

    $this->actingAs($this->officer)
        ->post(route('admissions.accept', $application), ['decision_note' => 'Strong results'])
        ->assertSessionHas('status');

    $application->refresh();

    expect($application->status)->toBe(ApplicationStatus::Accepted)
        ->and($application->decided_by)->toBe($this->officer->id)
        ->and($application->decided_at)->not->toBeNull()
        ->and($application->decision_note)->toBe('Strong results');
});

it('declines an application only with a reason', function () {
    $application = applicationWith($this);

    $this->actingAs($this->officer)
        ->post(route('admissions.reject', $application), ['decision_note' => ''])
        ->assertSessionHasErrors('decision_note');

    $this->post(route('admissions.reject', $application), ['decision_note' => 'Below the minimum grade'])
        ->assertSessionHas('status', 'Application declined.');

    expect($application->fresh()->status)->toBe(ApplicationStatus::Rejected);
});

it('lets a declined applicant see the reason', function () {
    $application = applicationWith($this, ApplicationStatus::Rejected, ['decision_note' => 'Below the minimum grade']);

    $this->actingAs($application->user)
        ->get('/apply')
        ->assertOk()
        ->assertSee('Not successful')
        ->assertSee('Below the minimum grade');
});

it('refuses decisions that do not fit the current status', function (ApplicationStatus $status, string $route) {
    $application = applicationWith($this, $status);

    $this->actingAs($this->officer)
        ->post(route($route, $application), ['decision_note' => 'x'])
        ->assertSessionHasErrors('action');
})->with([
    'shortlist an accepted application' => [ApplicationStatus::Accepted, 'admissions.shortlist'],
    'accept a declined application' => [ApplicationStatus::Rejected, 'admissions.accept'],
    'decline an accepted application' => [ApplicationStatus::Accepted, 'admissions.reject'],
    'accept a draft' => [ApplicationStatus::Draft, 'admissions.accept'],
]);

it('hides applications from officers at another campus', function () {
    $application = applicationWith($this);
    $outsider = userWithRole(Roles::ADMISSIONS_OFFICER, ['campus_id' => Campus::factory()->create()->id]);

    $this->actingAs($outsider)->get(route('admissions.show', $application))->assertNotFound();
    $this->post(route('admissions.accept', $application))->assertNotFound();

    expect($application->fresh()->status)->toBe(ApplicationStatus::Submitted);
});

it('writes decisions to the audit log', function () {
    $application = applicationWith($this);

    $this->actingAs($this->officer)->post(route('admissions.shortlist', $application));

    $log = AuditLog::where('auditable_type', Application::class)
        ->where('auditable_id', $application->id)
        ->where('event', 'updated')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($this->officer->id)
        ->and($log->new_values['status'])->toBe('shortlisted');
});
