<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Same idea as EnsureUserIsAdmin, but for role = organisation
class EnsureUserIsOrganisation
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isOrganisation(), 403);

        return $next($request);
    }
}
