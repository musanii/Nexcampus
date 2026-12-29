<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Campus;
use App\Models\Invoice;
use App\Models\Programme;
use App\Models\Student;
use App\Support\FeeAccount;
use App\Support\Roles;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate(Roles::STUDENT, 'web');
    $this->campus = Campus::factory()->create(['code' => 'MAIN']);
    $this->programme = Programme::factory()->for($this->campus)->create();
    $this->officer = userWithRole(Roles::ADMISSIONS_OFFICER, ['campus_id' => $this->campus->id]);
});

function acceptedApplication($test, ApplicationStatus $status = ApplicationStatus::Accepted): Application
{
    return Application::factory()
        ->for($test->campus)
        ->for($test->programme)
        ->for(applicantIn($test->campus, ['phone' => null]))
        ->withStatus($status)
        ->create(['intake' => '2027/2028', 'phone' => '0712345678']);
}

it('turns an accepted applicant into a student with an admission number', function () {
    $application = acceptedApplication($this);

    $this->actingAs($this->officer)
        ->post(route('admissions.convert', $application))
        ->assertSessionHas('status', 'Admitted. Admission number MAIN-ADM-000001 issued.');

    $application->refresh();
    $user = $application->user->fresh();
    $student = Student::firstOrFail();

    expect($application->status)->toBe(ApplicationStatus::Converted)
        ->and($application->student_id)->toBe($student->id)
        ->and($user->user_type)->toBe('student')
        ->and($user->reference_no)->toBe('MAIN-ADM-000001')
        ->and($user->phone)->toBe('0712345678')
        ->and($user->getRoleNames()->all())->toBe([Roles::STUDENT])
        ->and($student->user_id)->toBe($user->id)
        ->and($student->programme_id)->toBe($this->programme->id)
        ->and($student->year_of_study)->toBe(1)
        ->and($student->status)->toBe('active');
});

it('issues the first semester invoice from the matching fee structure', function () {
    $structure = feeStructureFor($this->campus, $this->programme, [
        ['Tuition', 4500000, false],
        ['Exam fee', 250000, false],
        ['Laundry', 300000, true],
    ], ['academic_year' => '2027/2028']);

    $application = acceptedApplication($this);

    $this->actingAs($this->officer)->post(route('admissions.convert', $application));

    $invoice = Invoice::with('items')->firstOrFail();

    expect($invoice->fee_structure_id)->toBe($structure->id)
        ->and($invoice->total_cents)->toBe(4750000)
        ->and($invoice->items)->toHaveCount(2)
        ->and($invoice->student_id)->toBe($application->fresh()->student_id)
        ->and(FeeAccount::for($application->fresh()->student)->balanceCents())->toBe(4750000);
});

it('ignores fee structures for another intake or semester', function () {
    feeStructureFor($this->campus, $this->programme, [['Tuition', 100, false]], ['academic_year' => '2026/2027']);
    feeStructureFor($this->campus, $this->programme, [['Tuition', 100, false]], ['academic_year' => '2027/2028', 'semester' => 2]);

    $this->actingAs($this->officer)->post(route('admissions.convert', acceptedApplication($this)));

    expect(Invoice::count())->toBe(0)
        ->and(Student::count())->toBe(1);
});

it('admits without an invoice when no fee structure exists yet', function () {
    $this->actingAs($this->officer)
        ->post(route('admissions.convert', acceptedApplication($this)))
        ->assertSessionHasNoErrors();

    expect(Student::count())->toBe(1)->and(Invoice::count())->toBe(0);
});

it('numbers admissions one after another', function () {
    $this->actingAs($this->officer);

    $first = acceptedApplication($this);
    $second = acceptedApplication($this);

    $this->post(route('admissions.convert', $first));
    $this->post(route('admissions.convert', $second));

    expect($first->fresh()->user->reference_no)->toBe('MAIN-ADM-000001')
        ->and($second->fresh()->user->reference_no)->toBe('MAIN-ADM-000002');
});

it('only admits accepted applications, and only once', function (ApplicationStatus $status) {
    $application = acceptedApplication($this, $status);

    $this->actingAs($this->officer)
        ->post(route('admissions.convert', $application))
        ->assertSessionHasErrors('action');

    expect(Student::count())->toBe(0);
})->with([
    ApplicationStatus::Submitted,
    ApplicationStatus::Shortlisted,
    ApplicationStatus::Rejected,
    ApplicationStatus::Converted,
]);

it('lets the new student sign in as a student and pay fees', function () {
    $application = acceptedApplication($this);
    $this->actingAs($this->officer)->post(route('admissions.convert', $application));
    $this->app['auth']->forgetGuards();

    $this->actingAs($application->user->fresh())
        ->get('/')
        ->assertOk()
        ->assertSee('Fee balance');

    $this->get('/apply')->assertForbidden();
});

it('shows the admission letter to an accepted applicant with the first fees', function () {
    feeStructureFor($this->campus, $this->programme, [['Tuition', 4500000, false], ['Library', 100000, false]], ['academic_year' => '2027/2028']);
    config(['nexcampus.joining_instructions' => 'Report on 5 January with your originals.']);

    $application = acceptedApplication($this);

    $this->actingAs($application->user)
        ->get('/apply/letter')
        ->assertOk()
        ->assertSee($application->user->name)
        ->assertSee($this->programme->name)
        ->assertSee('Report on 5 January with your originals.')
        ->assertSee('Tuition')
        ->assertSee('KES 46,000.00');
});

it('keeps the letter from applicants who are not accepted yet', function (ApplicationStatus $status) {
    $application = acceptedApplication($this, $status);

    $this->actingAs($application->user)->get('/apply/letter')->assertNotFound();
})->with([ApplicationStatus::Submitted, ApplicationStatus::Shortlisted, ApplicationStatus::Rejected]);

it('lets the admitted student still open the letter with their admission number', function () {
    $application = acceptedApplication($this);
    $this->actingAs($this->officer)->post(route('admissions.convert', $application));
    $this->app['auth']->forgetGuards();

    $this->actingAs($application->user->fresh())
        ->get('/apply/letter')
        ->assertOk()
        ->assertSee('MAIN-ADM-000001');
});

it('lets staff open the letter', function () {
    $application = acceptedApplication($this);

    $this->actingAs($this->officer)
        ->get(route('admissions.letter', $application))
        ->assertOk()
        ->assertSee('Letter of admission');

    $pending = acceptedApplication($this, ApplicationStatus::Submitted);

    $this->get(route('admissions.letter', $pending))->assertNotFound();
});

it('gives a student with no application no letter', function () {
    $this->actingAs(studentIn($this->campus)->user)->get('/apply/letter')->assertNotFound();
});
