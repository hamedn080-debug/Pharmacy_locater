<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('permission:inventory.manage'). Runs after "auth". */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        // A suspended account may still have an open session, so check on every request.
        abort_unless($user && $user->status === 'active' && $user->hasPermission($permission), 403);

        return $next($request);
    }
}
