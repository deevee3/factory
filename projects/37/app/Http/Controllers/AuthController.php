<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Workspace;
use App\Services\WorkOSAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController
{
    /*
     * Sign-in uses the shared Albert Pass WorkOS application: the client id
     * and API key are the same for every factory app. UndoLedger registers
     * only its own callback/redirect URL under Albert Pass.
     */
    public function __construct(
        private WorkOSAuth $workos,
        private Workspace $workspace,
    ) {
    }

    /**
     * Show the sign-in page. The only sign-in path is WorkOS AuthKit.
     */
    public function showLoginForm(): View
    {
        return view('auth.login', [
            'configured' => $this->workos->isConfigured(),
        ]);
    }

    /**
     * Start the WorkOS AuthKit sign-in flow.
     */
    public function login(): RedirectResponse
    {
        if (! $this->workos->isConfigured()) {
            return redirect()->route('login')
                ->with('error', 'Sign-in is not configured yet. Set WORKOS_CLIENT_ID and WORKOS_API_KEY (the shared Albert Pass values) in .env.');
        }

        return redirect($this->workos->signInUrl());
    }

    /**
     * WorkOS redirects back here after sign-in. Exchange the code for the
     * user, create or update the local user record, link that user to a team
     * workspace, and start a Laravel session. The session is Laravel's own
     * encrypted session cookie; the app stores no WorkOS tokens.
     */
    public function callback(Request $request): RedirectResponse
    {
        $code = $request->query('code');

        if (! $code) {
            return redirect()->route('login')
                ->with('error', 'Sign-in was not completed. Please try again.');
        }

        try {
            $workosUser = $this->workos->userFromAuthorizationCode((string) $code);
        } catch (\Throwable $e) {
            return redirect()->route('login')
                ->with('error', 'WorkOS sign-in failed: '.$e->getMessage());
        }

        $user = User::updateOrCreate(
            ['workos_id' => $workosUser['workos_id']],
            [
                'name' => $workosUser['name'],
                'email' => $workosUser['email'],
            ],
        );

        // Link the WorkOS identity to a team workspace (or create one).
        $this->workspace->ensureForUser($user);

        Auth::login($user, remember: true);

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Sign out locally. The app stores no WorkOS session, so there is no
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
