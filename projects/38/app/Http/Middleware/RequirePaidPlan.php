<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * The PRD's paid gating: the full logbook, the deposit-limit due list, and the
 * weekly review belong to a Hangover Recovery subscription or a Gamblers
 * Anonymous pilot seat. A free, cancelled, or past-due account is sent to the
 * billing page instead of the paid page.
 */
class RequirePaidPlan
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()?->isPaid()) {
            return redirect()->route('billing')->with(
                'error',
                'This page is part of Hangover Recovery ($9/mo) or a Gamblers Anonymous pilot seat. Your logs stay saved on the free plan.'
            );
        }

        return $next($request);
    }
}
