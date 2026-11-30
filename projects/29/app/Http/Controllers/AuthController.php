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
     * Show the sign-in page. The only sign-in path is WorkOS AuthKit through
     * the shared Albert Pass WorkOS application: one WorkOS application for
     * every factory app, and this app registers only its own redirect URL
     * under it. There is no per-app WorkOS client id or API key.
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
        // the app was never pointed at the shared Albert Pass application.
        if (! str_starts_with($clientId, 'client_') || $apiKey === '') {
            return redirect()->route('login')->with(
                'error',
                'Sign-in is not configured yet. Set WORKOS_CLIENT_ID (client_...) and WORKOS_API_KEY in .env from the shared Albert Pass WorkOS application, and register this app\'s callback URL ('.config('workos.redirect_url').') under it.'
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
     * WorkOS redirects back here after sign-in. Exchange the code for the real
     * WorkOS identity, create or update the local_only_users row, and start a
     * Laravel session. App data never lives in the browser: only this session
     * cookie.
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

        Auth::login($user, remember: true);

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Sign out locally. The kit stores no WorkOS session on the app's behalf.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
