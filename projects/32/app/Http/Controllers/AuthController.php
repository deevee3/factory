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
     * the shared Albert Pass WorkOS application: SignalTeardown has no WorkOS
     * application, client ID, or API key of its own, and registers only its
     * own redirect URL under Albert Pass.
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
        $configurationError = $this->configurationError();

        if ($configurationError) {
            return redirect()->route('login')->with('error', $configurationError);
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
     * create or update the local user record, and start a Laravel session.
     * The session is Laravel's own; the app stores no WorkOS tokens.
     */
    public function callback(Request $request): RedirectResponse
    {
        $configurationError = $this->configurationError();

        if ($configurationError) {
            return redirect()->route('login')->with('error', $configurationError);
        }

        $code = $request->query('code');

        if (! $code) {
            return redirect()->route('login')
                ->with('error', 'WorkOS sign-in failed: Albert Pass returned no code. Sign in again.');
        }

        WorkOS::setApiKey(config('workos.api_key'));
        WorkOS::setClientId(config('workos.client_id'));

        try {
            $userManagement = new UserManagement();

            $authResponse = $userManagement->authenticateWithCode(
                config('workos.client_id'),
                $code,
            );
        } catch (\Throwable $e) {
            return redirect()->route('login')
                ->with('error', 'WorkOS sign-in failed: '.$e->getMessage());
        }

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
     * Sign out locally. The app keeps no WorkOS session to revoke.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /**
     * The WorkOS guard. WorkOS client ids start with "client_"; a placeholder
     * means the app was cloned but never pointed at the shared Albert Pass
     * application, so the app says so instead of sending the user to an error
     * page.
     */
    private function configurationError(): ?string
    {
        $clientId = (string) config('workos.client_id');
        $apiKey = (string) config('workos.api_key');

        if (! str_starts_with($clientId, 'client_') || $apiKey === '' || str_contains($apiKey, 'replace_with_')) {
            return 'WorkOS sign-in is not configured yet. Copy .env.example to .env and set WORKOS_CLIENT_ID (client_...) and WORKOS_API_KEY from the shared Albert Pass WorkOS application, then sign in again.';
        }

        return null;
    }
}
