<?php

namespace App\Models\Scopes;

use App\Support\Roles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class CampusScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();

        if ($user === null || $user->campus_id === null) {
            return;
        }

        if ($user->hasRole(Roles::SUPER_ADMIN)) {
            return;
        }

        $builder->where($model->qualifyColumn('campus_id'), $user->campus_id);
    }
}
