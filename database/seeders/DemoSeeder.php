<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Models\Campus;
use App\Models\FeeStructure;
use App\Models\Programme;
use App\Models\Student;
use App\Models\User;
use App\Support\InvoiceGenerator;
use App\Support\PaymentRecorder;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoSeeder extends Seeder
{
    /**
     * Sample people and fees for trying the screens locally. Never runs in production.
     * Every account uses the password "password".
     */
    public function run(InvoiceGenerator $generator, PaymentRecorder $recorder): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The demo data must not be seeded in production.');
        }

        $this->call(DatabaseSeeder::class);

        $campus = Campus::where('code', config('nexcampus.campus_code'))->firstOrFail();
        $admin = User::where('email', config('nexcampus.admin_email') ?: 'admin@nexcampus.test')->firstOrFail();

        $accountant = $this->user($campus, 'accountant@nexcampus.test', 'Faith Accountant', Roles::ACCOUNTANT, 'staff');

        $programme = Programme::firstOrCreate(
            ['campus_id' => $campus->id, 'code' => 'DN'],
            ['name' => 'Diploma in Nursing', 'years' => 3],
        );

        $structure = FeeStructure::firstOrCreate(
            [
                'programme_id' => $programme->id,
                'academic_year' => '2026/2027',
                'year_of_study' => 1,
                'semester' => 1,
            ],
            ['campus_id' => $campus->id, 'name' => 'Year 1 Semester 1'],
        );

        if ($structure->items()->doesntExist()) {
            $structure->items()->createMany([
                ['name' => 'Tuition', 'amount_cents' => 4500000, 'is_optional' => false],
                ['name' => 'Exam fee', 'amount_cents' => 250000, 'is_optional' => false],
                ['name' => 'Library', 'amount_cents' => 100000, 'is_optional' => false],
                ['name' => 'Laundry', 'amount_cents' => 300000, 'is_optional' => true],
            ]);
        }

        foreach (['student@nexcampus.test' => 'Amina Student', 'student2@nexcampus.test' => 'Brian Student', 'student3@nexcampus.test' => 'Cynthia Student'] as $email => $name) {
            $number = 'SLM/2026/'.str_pad((string) (User::count() + 1), 4, '0', STR_PAD_LEFT);
            $user = $this->user($campus, $email, $name, Roles::STUDENT, 'student', $number);

            Student::firstOrCreate(
                ['user_id' => $user->id],
                ['campus_id' => $campus->id, 'programme_id' => $programme->id, 'year_of_study' => 1],
            );
        }

        $generator->generate($structure);

        $first = Student::whereHas('user', fn ($query) => $query->where('email', 'student@nexcampus.test'))->firstOrFail();

        if ($first->payments()->doesntExist()) {
            $recorder->record($first, 2000000, PaymentMethod::Mpesa, 'DEMO0000001', today()->toDateString(), $accountant);
        }

        $this->command?->info("Demo data ready. Sign in as {$admin->email}, accountant@nexcampus.test or student@nexcampus.test with the password 'password'.");
    }

    private function user(Campus $campus, string $email, string $name, string $role, string $type, ?string $referenceNo = null): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => 'password',
                'campus_id' => $campus->id,
                'user_type' => $type,
                'status' => 'active',
                'reference_no' => $referenceNo,
            ],
        );

        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }

        return $user;
    }
}
