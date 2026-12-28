<?php

use App\Support\Money;

it('formats cents as shillings', function (int $cents, string $expected) {
    expect(Money::format($cents))->toBe($expected);
})->with([
    [0, 'KES 0.00'],
    [4500000, 'KES 45,000.00'],
    [250050, 'KES 2,500.50'],
    [-10000, '-KES 100.00'],
]);

it('converts amounts to whole cents without drift', function (string|int|float $amount, int $expected) {
    expect(Money::toCents($amount))->toBe($expected);
})->with([
    ['45000', 4500000],
    ['2500.50', 250050],
    ['19.99', 1999],
    [0.1, 10],
    [7, 700],
]);
