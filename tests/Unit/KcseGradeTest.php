<?php

use App\Support\KcseGrade;

it('compares a grade with a minimum', function (string $grade, string $minimum, bool $expected) {
    expect(KcseGrade::meets($grade, $minimum))->toBe($expected);
})->with([
    ['A', 'C', true],
    ['B', 'C', true],
    ['C', 'C', true],
    ['C-', 'C', false],
    ['D', 'C', false],
    ['B-', 'B', false],
    ['E', 'D-', false],
]);

it('never meets a minimum when a grade is not recognised', function () {
    expect(KcseGrade::meets('Z', 'C'))->toBeFalse()
        ->and(KcseGrade::meets('B', 'Q'))->toBeFalse()
        ->and(KcseGrade::isValid('B+'))->toBeTrue()
        ->and(KcseGrade::isValid('F'))->toBeFalse();
});
