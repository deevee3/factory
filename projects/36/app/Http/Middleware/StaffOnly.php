<?php

namespace App\Http\Middleware;

use App\Models\AppSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * PRD role check: the admin review queue is only for WorkOS emails on the
 * staff allowlist stored in second_act_app_settings.
 */
class StaffOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $email = strtolower((string) $request->user()->email);

        if (! in_array($email, AppSetting::staffEmails(), true)) {
            return redirect()->route('dashboard')
                ->with('error', 'The review queue is staff-only. Ask for your WorkOS email to be added to the staff allowlist.');
        }

        return $next($request);
    }
}
