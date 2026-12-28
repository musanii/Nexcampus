<?php

namespace App\Support;

/**
 * Money is stored as whole cents (1 shilling = 100 cents) so sums never drift.
 */
final class Money
{
    public static function format(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';

        return $sign.'KES '.number_format(abs($cents) / 100, 2);
    }

    public static function toCents(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }
}
