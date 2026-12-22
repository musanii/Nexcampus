<?php

namespace Tests\Support;

use App\Models\Concerns\BelongsToCampus;
use Illuminate\Database\Eloquent\Model;

/** A throwaway model used only to test campus isolation before real campus-owned models exist. */
class ScopeProbe extends Model
{
    use BelongsToCampus;

    protected $table = 'scope_probes';

    protected $guarded = [];

    public $timestamps = false;
}
