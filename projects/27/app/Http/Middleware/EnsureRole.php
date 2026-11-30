<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role gate for the agent desk and the rule editor, as the PRD requires:
 * `role:agent,admin` for the desk, `role:admin` for the rule editor.
 * A user without the role gets a clear message, not a silent 404.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! in_array($user->role, $roles, true)) {
            return redirect()->route('dashboard')
                ->with('error', 'Your account ('.$user->role.') can open this page. Ask an admin for the agent or admin role in Settings.');
        }

        return $next($request);
    }
}
