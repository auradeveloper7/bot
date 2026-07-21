<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        $allowed = [];
        foreach ($roles as $role) {
            $allowed[] = Role::from($role);
        }

        if (! $user->hasAnyRole($allowed)) {
            abort(403);
        }

        return $next($request);
    }
}
