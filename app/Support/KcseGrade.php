<?php

namespace App\Support;

/**
 * KCSE mean grades, best first, so a programme can set a minimum grade.
 */
final class KcseGrade
{
    public const ORDER = ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D+', 'D', 'D-', 'E'];

    public static function isValid(string $grade): bool
    {
        return in_array($grade, self::ORDER, true);
    }

    public static function meets(string $grade, string $minimum): bool
    {
        $position = array_search($grade, self::ORDER, true);
        $required = array_search($minimum, self::ORDER, true);

        if ($position === false || $required === false) {
            return false;
        }

        return $position <= $required;
    }
}
