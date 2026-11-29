<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use WorkOS\UserManagement;
use WorkOS\WorkOS;

class AuthController extends Controller
{
    /**
     * Show the sign-in page. The only sign-in path is WorkOS AuthKit, through
     * the shared Albert Pass WorkOS application (one WorkOS application for
     * every factory app; SpendGate registers only its own redirect URL under
     * it).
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
     * workos-php 4.32.0 in vendor/).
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
                'WorkOS sign-in is not configured for SpendGate yet. Copy .env.example to .env and set WORKOS_CLIENT_ID (client_...) and WORKOS_API_KEY from the shared Albert Pass WorkOS application, then sign in again.'
            );
        }

        WorkOS::setApiKey(config('workos.api_key'));
        WorkOS::setClientId(config('workos.client_id'));

        $userManagement = new UserManagement();

        $url = $userManagement->getAuthorizationUrl(
            config('workos.redirect_url'),
            null, // state
            'authkit',
        );

        return redirect($url);
    }

    /**
     * WorkOS redirects back here after sign-in. Exchange the code for a user,
     * create or update the local user record, create the team if this user
     * does not have one yet (default rules, keywords, categories, and the
     * AGENT-001 card), and start a Laravel session.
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

        $userManagement = new UserManagement();

        try {
            $authResponse = $userManagement->authenticateWithCode(
                config('workos.client_id'),
                $code,
            );
        } catch (\WorkOS\Exception\WorkOSException $e) {
            // The code exchange failed (expired code, placeholder key, or a
            // WorkOS outage). Send the user back to the sign-in page with the
            // reason instead of a 500 page.
            return redirect()->route('login')->with(
                'error',
                'WorkOS sign-in failed: '.$e->getMessage().'. Check WORKOS_CLIENT_ID and WORKOS_API_KEY in .env, then sign in again.',
            );
        }

        $workosUser = $authResponse->user;

        $name = trim(($workosUser->firstName ?? '').' '.($workosUser->lastName ?? ''));

        $user = User::updateOrCreate(
            ['workos_id' => $workosUser->id],
            [
                'display_name' => $name !== '' ? $name : $workosUser->email,
                'email' => $workosUser->email,
            ],
        );

        // Signing in creates the team and its default card, rules, keywords,
        // and categories if they do not exist yet.
        $team = Team::forUser($user);

        Auth::login($user, remember: true);

        return redirect()->intended(route('dashboard'))
            ->with('status', 'Signed in. Team: '.$team->name.'. Continue to the dashboard to submit a spend request.');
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
