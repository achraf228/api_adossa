<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && ! $request->user()->isActive()) {
            throw new ApiException('Votre compte est inactif ou suspendu. Contactez le comité.', 403);
        }

        return $next($request);
    }
}
