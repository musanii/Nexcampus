<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Bank = 'bank';
    case Mpesa = 'mpesa';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Bank => 'Bank',
            self::Mpesa => 'M-Pesa',
        };
    }

    public function needsReference(): bool
    {
        return $this !== self::Cash;
    }
}
