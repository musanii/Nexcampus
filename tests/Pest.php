<?php

use App\Models\Application;
use App\Models\Campus;
use App\Models\FeeStructure;
use App\Models\Programme;
use App\Models\Student;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Create a user holding the given role. A campus is created unless campus_id is passed.
 *
 * @param  array<string, mixed>  $attributes
 */
function userWithRole(string $role, array $attributes = []): User
{
    Role::findOrCreate($role, 'web');

    $user = User::factory()->create($attributes + ['campus_id' => Campus::factory()]);
    $user->assignRole($role);

    return $user;
}

/**
 * Create a student (with a user who holds the student role) at the given campus.
 *
 * @param  array<string, mixed>  $attributes
 */
function studentIn(Campus $campus, array $attributes = [], ?Programme $programme = null): Student
{
    $programme ??= Programme::factory()->for($campus)->create();

    $user = userWithRole(Roles::STUDENT, [
        'campus_id' => $campus->id,
        'reference_no' => 'ADM/'.fake()->unique()->numerify('######'),
    ]);

    return Student::factory()->for($campus)->for($programme)->for($user)->create($attributes);
}

/**
 * Create a fee structure with items given as [name, cents, isOptional] rows.
 *
 * @param  array<int, array{0: string, 1: int, 2: bool}>  $items
 * @param  array<string, mixed>  $attributes
 */
function feeStructureFor(Campus $campus, Programme $programme, array $items, array $attributes = []): FeeStructure
{
    $structure = FeeStructure::factory()->for($campus)->for($programme)->create($attributes);

    foreach ($items as [$name, $cents, $isOptional]) {
        $structure->items()->create(['name' => $name, 'amount_cents' => $cents, 'is_optional' => $isOptional]);
    }

    return $structure;
}

/**
 * Create an applicant account at the given campus.
 *
 * @param  array<string, mixed>  $attributes
 */
function applicantIn(Campus $campus, array $attributes = []): User
{
    return userWithRole(Roles::APPLICANT, $attributes + ['campus_id' => $campus->id, 'user_type' => 'applicant']);
}

/**
 * Give an application the documents it needs before it can be submitted.
 */
function attachRequiredDocuments(Application $application): void
{
    foreach (Application::REQUIRED_DOCUMENTS as $type) {
        $application->documents()->create([
            'type' => $type,
            'original_name' => "{$type}.pdf",
            'path' => "applications/{$application->id}/{$type}.pdf",
            'mime' => 'application/pdf',
            'size_bytes' => 1000,
        ]);
    }
}
