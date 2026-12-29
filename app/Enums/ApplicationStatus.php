<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Shortlisted = 'shortlisted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Converted = 'converted';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Submitted',
            self::Shortlisted => 'Shortlisted',
            self::Accepted => 'Accepted',
            self::Rejected => 'Not successful',
            self::Converted => 'Admitted',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'badge-info',
            self::Submitted, self::Shortlisted => 'badge-warn',
            self::Accepted, self::Converted => 'badge-ok',
            self::Rejected => 'badge-bad',
        };
    }
}
