<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
   {
    // TAMBAH CODE INI
    if (! $request->user() || ! $request->user()->isAdmin()) {
        abort(403);
    }

    // KEKALKAN CODE INI
    return $next($request);
   }
}
