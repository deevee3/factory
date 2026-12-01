<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use WorkOS\UserManagement;
use WorkOS\WorkOS;

/**
 * Sign-in goes through WorkOS AuthKit using the shared Albert Pass WorkOS
 * application — one client id and API key for every factory app. This app
 * registers only its own callback URL under it:
 *   /auth/callback/second-act
 *
 * Verified against the installed workos-php 4.32.0: WorkOS is a static config
 * holder and UserManagement is instantiated directly (there is no AuthKit
 * class in this version).
 */
class AuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth/login', [
            'samples' => Assessment::samples(),
        ]);
    }

    /**
     * Start WorkOS sign-in. A placeholder client id means the app was cloned
     * but never pointed at Albert Pass, so the user gets a concrete repair
     * instruction instead of a dead end.
     */
    public function login(): RedirectResponse
    {
        $clientId = (string) config('workos.client_id');
        $apiKey = (string) config('workos.api_key');

        if ($clientId === '' || $apiKey === '' || str_contains($clientId, 'your_')) {
            return redirect()->route('login')
                ->with('error', 'WorkOS sign-in is not configured for this app yet. Copy .env.example to .env and set WORKOS_CLIENT_ID (client_…) and WORKOS_API_KEY from the shared Albert Pass WorkOS application, and register '.$this->callbackUrl().' as a Redirect URL under Albert Pass.');
        }

        WorkOS::setApiKey($apiKey);
        WorkOS::setClientId($clientId);

        $userManagement = new UserManagement();

        return redirect($userManagement->getAuthorizationUrl(
            $this->callbackUrl(),
            null,
            UserManagement::AUTHORIZATION_PROVIDER_AUTHKIT,
        ));
    }

    /**
     * WorkOS returns here. Exchange the code for the identity, create or
     * update the local user keyed on the WorkOS id, and start a Laravel
     * session.
     */
    public function callback(Request $request): RedirectResponse
    {
        $code = (string) $request->query('code', '');

        if (! $code) {
            return redirect()->route('login')
                ->with('error', 'Sign-in was not completed. Please try again.');
        }

        WorkOS::setApiKey((string) config('workos.api_key'));
        WorkOS::setClientId((string) config('workos.client_id'));

        try {
            $authResponse = (new UserManagement())->authenticateWithCode(
                (string) config('workos.client_id'),
                $code,
            );
        } catch (\Throwable $e) {
            return redirect()->route('login')
                ->with('error', 'WorkOS sign-in failed: '.$e->getMessage()
                    .' — check WORKOS_CLIENT_ID, WORKOS_API_KEY, and that '.$this->callbackUrl()
                    .' is registered as a Redirect URL under the shared Albert Pass application.');
        }

        $workosUser = $authResponse->user;
        $name = trim(($workosUser->firstName ?? '').' '.($workosUser->lastName ?? ''));

        $user = User::updateOrCreate(
            ['workos_id' => $workosUser->id],
            [
                'email' => $workosUser->email,
                'name' => $name !== '' ? $name : $workosUser->email,
            ],
        );

        Auth::login($user, remember: true);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function callbackUrl(): string
    {
        return config('workos.redirect_url') ?: config('app.url').config('second_act.callback_path');
    }
}
