<?php

namespace App\Http\Controllers;

use App\Models\Invite;
use App\Models\Org;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use WorkOS\UserManagement;
use WorkOS\WorkOS;

/**
 * Sign-in through the shared Albert Pass WorkOS application (Albert Pass by
 * Glenride): one WorkOS application for every factory app. Hearthline
 * registers only its own callback/redirect URL under it — there is no per-app
 * WorkOS client id or API key. WorkOS sessions stay in Laravel's own session;
 * nothing WorkOS-related is stored in the app tables.
 */
class AuthController extends Controller
{
    /**
     * Show the sign-in page. The only sign-in path is WorkOS AuthKit.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Start the WorkOS AuthKit sign-in flow.
     *
     * workos-php 4.x has no `new WorkOS($apiKey)` constructor and no
     * `->userManagement` property: WorkOS is a static config holder and
     * UserManagement is instantiated directly (verified against the installed
     * workos-php in vendor/).
     */
    public function login(): RedirectResponse
    {
        $clientId = (string) config('workos.client_id');
        $apiKey = (string) config('workos.api_key');

        // WorkOS client ids always start with "client_". A placeholder means
        // the app was cloned but never pointed at the shared Albert Pass app.
        if (! str_starts_with($clientId, 'client_') || $apiKey === '') {
            return redirect()->route('login')->with(
                'error',
                'WorkOS sign-in is not configured for this app yet. Copy .env.example to .env and set WORKOS_CLIENT_ID (client_...) and WORKOS_API_KEY from the shared Albert Pass WorkOS application, then sign in again.'
            );
        }

        WorkOS::setApiKey(config('workos.api_key'));
        WorkOS::setClientId(config('workos.client_id'));

        $userManagement = new UserManagement;

        $url = $userManagement->getAuthorizationUrl(
            config('workos.redirect_url'),
            null, // state
            'authkit',
        );

        return redirect($url);
    }

    /**
     * WorkOS redirects back here after sign-in. Exchange the code for a user,
     * create or update the local user record, attach the person to their org
     * and role, and start a Laravel session.
     */
    public function callback(Request $request): RedirectResponse
    {
        $code = $request->query('code');

        if (! $code) {
            return redirect()->route('login')
                ->with('error', 'Sign-in was not completed. Please try again.');
        }

        WorkOS::setApiKey(config('workos.api_key'));
        WorkOS::setClientId(config('workos.client_id'));

        try {
            $authResponse = (new UserManagement)->authenticateWithCode(
                config('workos.client_id'),
                $code,
            );
        } catch (\Throwable $e) {
            // Sign-in failure is a real user path: say plainly what went wrong
            // instead of leaving a blank page.
            return redirect()->route('login')
                ->with('error', 'WorkOS sign-in failed: '.$e->getMessage());
        }

        $workosUser = $authResponse->user;
        $name = trim(($workosUser->firstName ?? '').' '.($workosUser->lastName ?? ''));

        $user = $this->linkUser(
            (string) $workosUser->id,
            (string) $workosUser->email,
            $name !== '' ? $name : $workosUser->email,
        );

        $user = $this->attachInvite($user);

        if ($user === null) {
            return redirect()->route('login')->with(
                'error',
                'That client invite link expired. Ask your caseworker to send a new one from the client list.'
            );
        }

        $block = $this->signInBlock($user);

        if ($block !== null) {
            // A deactivated client keeps their anchor history but cannot sign in.
            Auth::logout();

            return redirect()->route('login')->with('error', $block);
        }

        Auth::login($user, remember: true);

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Create or update the local user for a verified WorkOS identity. There is
     * no password here: WorkOS is the only sign-in path.
     */
    public function linkUser(string $workosId, string $email, string $name): User
    {
        return User::updateOrCreate(
            ['workos_user_id' => $workosId],
            [
                'name' => $name,
                'email' => strtolower($email),
            ],
        );
    }

    /**
     * Attach a signing-in user to their org: through an accepted client invite,
     * or — for the first account of the org — as its admin so settings and
     * billing are reachable from the first sign-in. Returns null when the
     * invite link is expired, which is the sign-in failure path.
     */
    public function attachInvite(User $user): ?User
    {
        $invite = Invite::where('email', $user->email)
            ->where('status', 'pending')
            ->latest()
            ->first();

        if ($invite && ! $invite->isValid()) {
            $invite->update(['status' => 'expired']);

            return null; // the sign-in path stops here and shows the repair action
        }

        if ($invite) {
            // A client arriving through an invite link: scoped to the org that
            // created them.
            $user->update(['org_id' => $invite->org_id, 'role' => 'client']);
            $invite->update(['status' => 'accepted']);

            if ($invite->client) {
                $invite->client->update(['user_id' => $user->id]);
            }

            return $user;
        }

        if (! $user->org_id) {
            $org = Org::first();

            if ($org) {
                $hasAdmin = User::where('org_id', $org->id)->where('role', 'admin')->exists();

                $user->update([
                    'org_id' => $org->id,
                    'role' => $hasAdmin ? 'staff' : 'admin',
                ]);
            }
        }

        return $user;
    }

    /**
     * Why this account may not sign in, or null if it may. A deactivated client
     * account is closed to the person but stays readable to their org's staff.
     */
    public function signInBlock(User $user): ?string
    {
        if ($user->isClient() && $user->client && $user->client->status !== 'active') {
            return 'This client account has been deactivated by their organization. Their anchor history is still available to staff.';
        }

        return null;
    }

    /**
     * Sign out locally. The kit stores no WorkOS session, so there is no
     * WorkOS session to revoke here.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
