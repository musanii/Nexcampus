<?php

use App\Models\Campus;
use App\Support\DocumentNumber;

it('counts up without gaps for each document type', function () {
    $campus = Campus::factory()->create(['code' => 'MAIN']);

    expect(DocumentNumber::next($campus->id, 'invoice'))->toBe('MAIN-INV-000001')
        ->and(DocumentNumber::next($campus->id, 'invoice'))->toBe('MAIN-INV-000002')
        ->and(DocumentNumber::next($campus->id, 'receipt'))->toBe('MAIN-RCT-000001');
});

it('keeps a separate sequence for each campus', function () {
    $first = Campus::factory()->create(['code' => 'AAA']);
    $second = Campus::factory()->create(['code' => 'BBB']);

    DocumentNumber::next($first->id, 'invoice');
    DocumentNumber::next($first->id, 'invoice');

    expect(DocumentNumber::next($second->id, 'invoice'))->toBe('BBB-INV-000001');
});
