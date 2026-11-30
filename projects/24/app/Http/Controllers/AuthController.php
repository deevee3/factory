<?php

namespace App\Http\Controllers;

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
     * Show the sign-in page. The only sign-in path is WorkOS AuthKit.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Start the WorkOS AuthKit sign-in flow.
     *
     * The landing page's prompt travels through sign-in: "Surprise me"
     * links here with ?prompt=..., and it is kept in the session so the
     * dashboard and the first draw can use it after sign-in.
     *
     * workos-php 4.x has no `new WorkOS($apiKey)` constructor and no
     * `->userManagement` property: WorkOS is a static config holder and
     * UserManagement is instantiated directly.
     */
    public function login(Request $request): RedirectResponse
    {
        $prompt = trim((string) $request->query('prompt', ''));

        if ($prompt !== '') {
            $request->session()->put('prompt', $prompt);
        }

        $clientId = (string) config('workos.client_id');
        $apiKey = (string) config('workos.api_key');

        // WorkOS client ids always start with "client_". A placeholder means
        // the app was cloned but never pointed at the shared Albert Pass
        // application, so sending the user to WorkOS would only produce a
        // confusing "Invalid client ID" page.
        if (! str_starts_with($clientId, 'client_') || $apiKey === '') {
            return redirect()->route('login')->with(
                'error',
                'WorkOS sign-in is not configured for this app yet. Copy .env.example to .env and set WORKOS_CLIENT_ID (client_...) and WORKOS_API_KEY from the shared Albert Pass WorkOS application, then sign in again.'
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
     * WorkOS redirects back here after sign-in. Exchange the code for a
     * user, create or update the local user record, and start a Laravel
     * session. The plan state is created on first sign-in.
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

        $authResponse = $userManagement->authenticateWithCode(
            config('workos.client_id'),
            $code,
        );

        $workosUser = $authResponse->user;

        $name = trim(($workosUser->firstName ?? '').' '.($workosUser->lastName ?? ''));

        $user = User::updateOrCreate(
            ['workos_id' => $workosUser->id],
            [
                'name' => $name !== '' ? $name : $workosUser->email,
                'email' => $workosUser->email,
            ],
        );

        $user->settings();

        Auth::login($user, remember: true);

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Sign out locally. The kit stores no WorkOS session, so there is
     * no WorkOS session to revoke here.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
