<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;

/** Usage : ->middleware('role:admin,editor') */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user() ?? throw new AuthenticationException();

        if (! in_array($user->role->value, $roles, true)) {
            throw new ApiException('Accès interdit : droits insuffisants.', 403);
        }

        return $next($request);
    }
}
