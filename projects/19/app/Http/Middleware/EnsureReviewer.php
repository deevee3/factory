<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The review queue belongs to named humans. A signed-in user reaches it only
 * if they have an ACTIVE reviewer row (or are the factory admin, who watches
 * the queue).
 */
class EnsureReviewer
{
    public function handle(Request $request, \Closure $next): Response
    {
        $user = $request->user();

        if (! $user || (! $user->isReviewer() && ! $user->isAdmin())) {
            return redirect()->route('dashboard')
                ->with('error', 'The review queue is for named reviewers. Ask the factory admin to add you as a reviewer, or pay for a review to get one assigned to you.');
        }

        return $next($request);
    }
}
