<?php

use App\Models\Application;
use App\Models\Campus;
use App\Models\Programme;
use App\Support\Roles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    $this->campus = Campus::factory()->create();
    $this->applicant = applicantIn($this->campus);
    $this->application = Application::factory()
        ->for($this->campus)
        ->for(Programme::factory()->for($this->campus)->create())
        ->for($this->applicant)
        ->create();

    $this->actingAs($this->applicant)->post('/apply/documents', [
        'type' => 'certificate',
        'file' => UploadedFile::fake()->create('kcse.pdf', 50, 'application/pdf'),
    ]);

    $this->document = $this->application->documents()->firstOrFail();
    $this->app['auth']->forgetGuards();
});

it('lets the applicant open their own document', function () {
    $this->actingAs($this->applicant)
        ->get(route('applications.documents.download', $this->document))
        ->assertOk();
});

it('lets admissions staff at the same campus open it', function () {
    $this->actingAs(userWithRole(Roles::ADMISSIONS_OFFICER, ['campus_id' => $this->campus->id]))
        ->get(route('applications.documents.download', $this->document))
        ->assertOk();
});

it('keeps other applicants out', function () {
    $this->actingAs(applicantIn($this->campus))
        ->get(route('applications.documents.download', $this->document))
        ->assertForbidden();
});

it('keeps staff at another campus out', function () {
    $this->actingAs(userWithRole(Roles::ADMISSIONS_OFFICER, ['campus_id' => Campus::factory()->create()->id]))
        ->get(route('applications.documents.download', $this->document))
        ->assertNotFound();
});

it('sends guests to sign in', function () {
    $this->get(route('applications.documents.download', $this->document))->assertRedirect('/login');
});
