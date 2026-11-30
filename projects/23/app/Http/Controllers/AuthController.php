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
     * Show the sign-in page. The only sign-in path is WorkOS AuthKit,
     * through the shared Albert Pass WorkOS application.
     */
    public function showLoginForm(): View
    {
        return view('auth.login', [
            'workosConfigured' => $this->workosConfigured(),
        ]);
    }

    /**
     * Start the WorkOS AuthKit sign-in flow.
     *
     * workos-php 4.x has no `new WorkOS($apiKey)` constructor and no
     * `->userManagement` property: WorkOS is a static config holder and
     * UserManagement is instantiated directly. (Verified against the
     * installed workos-php 4.32.0 in vendor/.)
     */
    public function login(): RedirectResponse
    {
        if (! $this->workosConfigured()) {
            return redirect()->route('login')
                ->with('error', 'Sign-in isn\'t configured yet. Set WORKOS_CLIENT_ID and WORKOS_API_KEY in .env, and register this app\'s redirect URL under Albert Pass.');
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
     * user, create or update the local user record, create the household
     * workspace if it does not exist yet, and start a Laravel session.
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
            ['workos_user_id' => $workosUser->id],
            [
                'name' => $name !== '' ? $name : $workosUser->email,
                'email' => $workosUser->email,
            ],
        );

        // One CareLoop workspace per signed-in household.
        $user->ensureWorkspace();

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

    /**
     * WorkOS is configured only when real credentials are in place; the
     * placeholders in .env.example must be replaced first.
     */
    protected function workosConfigured(): bool
    {
        $clientId = (string) config('workos.client_id');
        $apiKey = (string) config('workos.api_key');

        return $clientId !== ''
            && $apiKey !== ''
            && ! str_contains($clientId, 'your_')
            && ! str_contains($apiKey, '<');
    }
}
