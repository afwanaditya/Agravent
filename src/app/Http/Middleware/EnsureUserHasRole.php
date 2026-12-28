<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Pemakaian: role:admin atau role:staf_dinas,kepala_dinas.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless(
            $request->user()?->hasRole(...$roles) ?? false,
            403,
            'Anda tidak memiliki hak akses ke halaman ini.'
        );

        return $next($request);
    }
}
