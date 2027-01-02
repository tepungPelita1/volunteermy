<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Same idea as EnsureUserIsAdmin, but for role = organisation.
//   'organisation'          -> any organisation
//   'organisation:approved' -> only one the admin has approved
class EnsureUserIsOrganisation
{
    public function handle(Request $request, Closure $next, ?string $status = null): Response
    {
        abort_unless($request->user()?->isOrganisation(), 403);

        if ($status && $request->user()->organisation->status !== $status) {
            return redirect()->route('org.dashboard')->with('status', 'You can post listings after an admin approves your organisation.');
        }

        return $next($request);
    }
}
