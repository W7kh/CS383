<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-based access control [Course: Lecture 06].
 *
 * Usage in routes:  Route::middleware(['auth', 'role:admin'])           -> admins only
 *                   Route::middleware(['auth', 'role:admin,agent'])     -> admins OR agents
 *
 * Laravel 13 note: the alias 'role' is registered in bootstrap/app.php (->withMiddleware),
 * because app/Http/Kernel.php ($middlewareAliases, shown in the Laravel 11 slides) no longer exists.
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // 'auth' runs first, so auth()->user() is never null here.
        if (! in_array(auth()->user()->role, $roles)) {
            abort(403, 'You are not authorized to access this page.');
        }

        return $next($request);
    }
}
