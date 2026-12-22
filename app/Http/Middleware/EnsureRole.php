<?php

namespace App\Http\Middleware;

use App\Support\Roles;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage on a route: ->middleware(EnsureRole::class.':accountant,admin')
 * Super administrators always pass.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        if ($user->hasRole(Roles::SUPER_ADMIN) || $user->hasAnyRole($roles)) {
            return $next($request);
        }

        abort(403, 'You do not have access to this page.');
    }
}
