<?php

namespace App\Models\Concerns;

use App\Models\Campus;
use App\Models\Scopes\CampusScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Put this on any model whose table has a campus_id column. Queries are then
 * limited to the signed-in user's campus, and new rows get that campus unless
 * one is given. Users with no campus, and super administrators, see all campuses.
 */
trait BelongsToCampus
{
    public static function bootBelongsToCampus(): void
    {
        static::addGlobalScope(new CampusScope());

        static::creating(function ($model) {
            if ($model->campus_id === null && auth()->check()) {
                $model->campus_id = auth()->user()->campus_id;
            }
        });
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }
}
