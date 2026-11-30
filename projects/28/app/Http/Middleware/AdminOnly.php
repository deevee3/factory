<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin pages require the app admin role: an ownpack_user_roles row with
 * role=admin, or the email configured as this app's admin.
 */
class AdminOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isAdmin()) {
            abort(403, 'OwnPack admin pages are only available to the configured admin account.');
        }

        return $next($request);
    }
}
