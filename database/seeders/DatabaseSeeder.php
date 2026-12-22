<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the first campus and the first super administrator.
     */
    public function run(): void
    {
        $email = config('nexcampus.admin_email');
        $password = config('nexcampus.admin_password');

        if (app()->isProduction() && (! $email || ! $password)) {
            throw new RuntimeException(
                'Set NEXCAMPUS_ADMIN_EMAIL and NEXCAMPUS_ADMIN_PASSWORD in .env before seeding in production.'
            );
        }

        // Development defaults only. These are never used in production.
        $email = $email ?: 'admin@nexcampus.test';
        $password = $password ?: 'password';

        $this->call(RolesSeeder::class);

        $campus = Campus::firstOrCreate(
            ['code' => config('nexcampus.campus_code')],
            ['name' => config('nexcampus.campus_name')],
        );

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => config('nexcampus.admin_name'),
                'password' => $password,
                'campus_id' => $campus->id,
                'user_type' => 'staff',
                'status' => 'active',
            ],
        );

        if (! $admin->hasRole(Roles::SUPER_ADMIN)) {
            $admin->assignRole(Roles::SUPER_ADMIN);
        }
    }
}
