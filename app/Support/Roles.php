<?php

namespace App\Support;

/**
 * The roles NexCampus ships with. Colleges can add more later; these are the
 * defaults used by the seeders and the access rules.
 */
final class Roles
{
    public const SUPER_ADMIN = 'super_admin';

    public const ADMIN = 'admin';

    public const STUDENT = 'student';

    public const PARENT = 'parent';

    public const TUTOR = 'tutor';

    public const EXAM_OFFICER = 'exam_officer';

    public const ACCOUNTANT = 'accountant';

    public const HR_OFFICER = 'hr_officer';

    public const HOSTEL_MANAGER = 'hostel_manager';

    public const LIBRARIAN = 'librarian';

    public const ADMISSIONS_OFFICER = 'admissions_officer';

    public const APPLICANT = 'applicant';

    public const ALL = [
        self::SUPER_ADMIN,
        self::ADMIN,
        self::STUDENT,
        self::PARENT,
        self::TUTOR,
        self::EXAM_OFFICER,
        self::ACCOUNTANT,
        self::HR_OFFICER,
        self::HOSTEL_MANAGER,
        self::LIBRARIAN,
        self::ADMISSIONS_OFFICER,
        self::APPLICANT,
    ];
}
