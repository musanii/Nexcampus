<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Campus;
use App\Models\Programme;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    $this->campus = Campus::factory()->create();
    $this->programme = Programme::factory()->for($this->campus)->create();
    $this->applicant = applicantIn($this->campus);
});

function startedApplication($test, array $state = []): Application
{
    return Application::factory()
        ->for($test->campus)
        ->for($test->programme)
        ->for($test->applicant)
        ->create($state);
}

function validDetails(array $overrides = []): array
{
    return array_merge([
        'date_of_birth' => '2006-04-12',
        'gender' => 'female',
        'national_id' => '38123456',
        'phone' => '0712345678',
        'address' => 'P.O. Box 100, Nairobi',
        'guardian_name' => 'Jane Guardian',
        'guardian_phone' => '0722000111',
        'previous_school' => 'Nairobi Girls High School',
        'kcse_grade' => 'B',
        'kcse_year' => 2026,
    ], $overrides);
}

it('shows the programmes that are open', function () {
    Programme::factory()->for($this->campus)->create(['name' => 'Closed Programme', 'accepting_applications' => false]);

    $this->actingAs($this->applicant)
        ->get('/apply')
        ->assertOk()
        ->assertSee($this->programme->name)
        ->assertDontSee('Closed Programme');
});

it('starts a draft application with the intake and fee from settings', function () {
    config(['nexcampus.intake' => '2027/2028', 'nexcampus.application_fee' => 500]);

    $this->actingAs($this->applicant)
        ->post('/apply', ['programme_id' => $this->programme->id])
        ->assertRedirect(route('applications.show'));

    $application = Application::firstOrFail();

    expect($application->status)->toBe(ApplicationStatus::Draft)
        ->and($application->intake)->toBe('2027/2028')
        ->and($application->fee_cents)->toBe(50000)
        ->and($application->user_id)->toBe($this->applicant->id)
        ->and($application->campus_id)->toBe($this->campus->id);
});

it('refuses a closed programme and a programme at another campus', function () {
    $closed = Programme::factory()->for($this->campus)->create(['accepting_applications' => false]);
    $elsewhere = Programme::factory()->for(Campus::factory()->create())->create();

    $this->actingAs($this->applicant);

    $this->post('/apply', ['programme_id' => $closed->id])->assertNotFound();
    $this->post('/apply', ['programme_id' => $elsewhere->id])->assertNotFound();

    expect(Application::count())->toBe(0);
});

it('does not start a second application', function () {
    startedApplication($this);

    $this->actingAs($this->applicant)
        ->post('/apply', ['programme_id' => $this->programme->id])
        ->assertRedirect(route('applications.show'));

    expect(Application::count())->toBe(1);
});

it('saves personal details on a draft', function () {
    startedApplication($this);

    $this->actingAs($this->applicant)
        ->put('/apply', validDetails())
        ->assertSessionHas('status', 'Details saved.');

    $application = Application::firstOrFail();

    expect($application->kcse_grade)->toBe('B')
        ->and($application->national_id)->toBe('38123456')
        ->and($application->date_of_birth->toDateString())->toBe('2006-04-12');
});

it('rejects unrecognised grades and future dates of birth', function () {
    startedApplication($this);

    $this->actingAs($this->applicant)
        ->put('/apply', validDetails(['kcse_grade' => 'F', 'date_of_birth' => now()->addYear()->toDateString()]))
        ->assertSessionHasErrors(['kcse_grade', 'date_of_birth']);
});

it('will not submit until details and documents are complete', function () {
    startedApplication($this);

    $this->actingAs($this->applicant)
        ->post('/apply/submit')
        ->assertSessionHasErrors('submit');

    expect(Application::first()->status)->toBe(ApplicationStatus::Draft);
});

it('names the documents that are missing', function () {
    startedApplication($this, validDetails());

    $this->actingAs($this->applicant)
        ->post('/apply/submit')
        ->assertSessionHasErrors('submit');

    expect(Application::first()->missingDocuments())->toBe(['national_id', 'certificate']);
});

it('submits a complete application and then locks it', function () {
    $application = startedApplication($this, validDetails());
    attachRequiredDocuments($application);

    $this->actingAs($this->applicant)
        ->post('/apply/submit')
        ->assertSessionHas('status');

    $application->refresh();

    expect($application->status)->toBe(ApplicationStatus::Submitted)
        ->and($application->submitted_at)->not->toBeNull();

    $this->put('/apply', validDetails(['kcse_grade' => 'A']))->assertForbidden();
    $this->post('/apply/submit')->assertForbidden();
});

it('uploads a document to private storage', function () {
    $application = startedApplication($this);

    $this->actingAs($this->applicant)
        ->post('/apply/documents', [
            'type' => 'national_id',
            'file' => UploadedFile::fake()->create('id.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHas('status', 'Document uploaded.');

    $document = $application->documents()->firstOrFail();

    expect($document->type)->toBe('national_id')
        ->and($document->original_name)->toBe('id.pdf');

    Storage::assertExists($document->path);
});

it('rejects documents of the wrong kind or size', function (string $name, int $kilobytes, string $mime) {
    startedApplication($this);

    $this->actingAs($this->applicant)
        ->post('/apply/documents', [
            'type' => 'certificate',
            'file' => UploadedFile::fake()->create($name, $kilobytes, $mime),
        ])
        ->assertSessionHasErrors('file');
})->with([
    'text file' => ['notes.txt', 10, 'text/plain'],
    'too large' => ['scan.pdf', 5000, 'application/pdf'],
]);

it('rejects an unknown document type', function () {
    startedApplication($this);

    $this->actingAs($this->applicant)
        ->post('/apply/documents', [
            'type' => 'selfie',
            'file' => UploadedFile::fake()->create('id.pdf', 10, 'application/pdf'),
        ])
        ->assertSessionHasErrors('type');
});

it('removes a document from a draft', function () {
    $application = startedApplication($this);
    $this->actingAs($this->applicant)->post('/apply/documents', [
        'type' => 'photo',
        'file' => UploadedFile::fake()->create('me.png', 10, 'image/png'),
    ]);
    $document = $application->documents()->firstOrFail();

    $this->delete(route('applications.documents.destroy', $document))->assertSessionHas('status');

    expect($application->documents()->count())->toBe(0);
    Storage::assertMissing($document->path);
});

it('does not let an applicant remove someone elses document', function () {
    $mine = startedApplication($this);
    $other = Application::factory()->for($this->campus)->for($this->programme)->for(applicantIn($this->campus))->create();
    attachRequiredDocuments($other);

    $this->actingAs($this->applicant)
        ->delete(route('applications.documents.destroy', $other->documents()->first()))
        ->assertNotFound();

    expect($other->documents()->count())->toBe(2)
        ->and($mine->documents()->count())->toBe(0);
});

it('stops uploads once the application is submitted', function () {
    startedApplication($this, ['status' => ApplicationStatus::Submitted]);

    $this->actingAs($this->applicant)
        ->post('/apply/documents', [
            'type' => 'other',
            'file' => UploadedFile::fake()->create('extra.pdf', 10, 'application/pdf'),
        ])
        ->assertForbidden();
});
