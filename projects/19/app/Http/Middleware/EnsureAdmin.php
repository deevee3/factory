<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reviewer onboarding and the audit trail are for the factory admin only.
 */
class EnsureAdmin
{
    public function handle(Request $request, \Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            return redirect()->route('dashboard')
                ->with('error', 'Reviewer onboarding and the audit log are for the factory admin.');
        }

        return $next($request);
    }
}
