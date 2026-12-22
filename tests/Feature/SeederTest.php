<?php

use App\Models\Campus;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\DatabaseSeeder;
use Spatie\Permission\Models\Role;

it('creates the roles, the first campus and a super admin', function () {
    config(['nexcampus.admin_email' => 'boss@example.com', 'nexcampus.admin_password' => 'pw-12345']);

    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'boss@example.com')->firstOrFail();

    expect(Role::count())->toBe(count(Roles::ALL))
        ->and(Campus::count())->toBe(1)
        ->and($admin->hasRole(Roles::SUPER_ADMIN))->toBeTrue()
        ->and($admin->campus_id)->not->toBeNull();
});

it('changes nothing when run twice', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Campus::count())->toBe(1)
        ->and(User::count())->toBe(1)
        ->and(Role::count())->toBe(count(Roles::ALL));
});

it('refuses to seed in production without admin details', function () {
    config(['nexcampus.admin_email' => null, 'nexcampus.admin_password' => null]);
    $this->app['env'] = 'production';

    $this->seed(DatabaseSeeder::class);
})->throws(RuntimeException::class);
