<?php

use App\Models\Campus;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Support\ScopeProbe;

beforeEach(function () {
    Schema::create('scope_probes', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('campus_id')->nullable();
        $table->string('name');
    });

    $this->campusA = Campus::factory()->create();
    $this->campusB = Campus::factory()->create();

    ScopeProbe::create(['name' => 'in-a', 'campus_id' => $this->campusA->id]);
    ScopeProbe::create(['name' => 'in-b', 'campus_id' => $this->campusB->id]);
});

it('shows a user only their own campus', function () {
    $this->actingAs(User::factory()->create(['campus_id' => $this->campusA->id]));

    expect(ScopeProbe::pluck('name')->all())->toBe(['in-a']);
});

it('gives new rows the signed-in users campus', function () {
    $this->actingAs(User::factory()->create(['campus_id' => $this->campusB->id]));

    $row = ScopeProbe::create(['name' => 'new']);

    expect($row->campus_id)->toBe($this->campusB->id);
});

it('lets a super admin see every campus', function () {
    $this->actingAs(userWithRole(Roles::SUPER_ADMIN, ['campus_id' => $this->campusA->id]));

    expect(ScopeProbe::count())->toBe(2);
});

it('applies no filter when nobody is signed in', function () {
    expect(ScopeProbe::count())->toBe(2);
});
