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

    /*
    |--------------------------------------------------------------------------
    | Admissions
    |--------------------------------------------------------------------------
    |
    | The intake now open for applications, the application fee in whole
    | shillings (0 for none), and the joining instructions printed on admission letters.
    |
    */

    'intake' => env('NEXCAMPUS_INTAKE', '2027/2028'),
    'application_fee' => (int) env('NEXCAMPUS_APPLICATION_FEE', 0),
    'joining_instructions' => env(
        'NEXCAMPUS_JOINING_INSTRUCTIONS',
        'Report to the registrar with your original certificates, national ID and passport photographs. Bring proof of the first payment shown below.'
    ),

];
