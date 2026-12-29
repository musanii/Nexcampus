<?php

return [

    /*
    |--------------------------------------------------------------------------
    | First campus and first administrator
    |--------------------------------------------------------------------------
    |
    | Used by DatabaseSeeder. In production the administrator email and
    | password must be set in .env; the seeder refuses to use defaults there.
    |
    */

    'campus_code' => env('NEXCAMPUS_CAMPUS_CODE', 'MAIN'),
    'campus_name' => env('NEXCAMPUS_CAMPUS_NAME', 'Main Campus'),

    'admin_name' => env('NEXCAMPUS_ADMIN_NAME', 'System Administrator'),
    'admin_email' => env('NEXCAMPUS_ADMIN_EMAIL'),
    'admin_password' => env('NEXCAMPUS_ADMIN_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Fee clearance
    |--------------------------------------------------------------------------
    |
    | The share of everything invoiced (arrears included) that a student must
    | have paid to count as cleared. Set by the college's fee policy.
    |
    */

    'clearance_percent' => (int) env('NEXCAMPUS_CLEARANCE_PERCENT', 100),

];
