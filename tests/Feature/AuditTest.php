<?php

use App\Models\AuditLog;
use App\Models\Campus;
use App\Models\User;

it('logs a created record with the signed-in user', function () {
    $user = User::factory()->create(['campus_id' => Campus::factory()]);

    $this->actingAs($user);
    $campus = Campus::factory()->create(['name' => 'Second']);

    $log = AuditLog::where('auditable_type', Campus::class)
        ->where('auditable_id', $campus->id)
        ->where('event', 'created')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($user->id)
        ->and($log->new_values['name'])->toBe('Second');
});

it('records old and new values on update', function () {
    $campus = Campus::factory()->create(['name' => 'Main']);

    $campus->update(['name' => 'Main Campus']);

    $log = AuditLog::where('auditable_type', Campus::class)
        ->where('auditable_id', $campus->id)
        ->where('event', 'updated')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->old_values['name'])->toBe('Main')
        ->and($log->new_values['name'])->toBe('Main Campus');
});

it('never writes passwords or tokens to the log', function () {
    $user = User::factory()->create();
    $user->update(['password' => 'another-secret']);

    $logs = AuditLog::where('auditable_type', User::class)->get();

    expect($logs)->not->toBeEmpty();

    foreach ($logs as $log) {
        expect($log->new_values ?? [])->not->toHaveKeys(['password', 'remember_token'])
            ->and($log->old_values ?? [])->not->toHaveKeys(['password', 'remember_token']);
    }
});

it('cannot be changed or deleted', function () {
    Campus::factory()->create();
    $log = AuditLog::firstOrFail();

    expect($log->update(['event' => 'tampered']))->toBeFalse()
        ->and($log->delete())->toBeFalse()
        ->and($log->fresh()->event)->not->toBe('tampered');
});
