<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\WorkOSAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(protected WorkOSAuth $workos)
    {
    }

    /**
     * Show the sign-in page. The only sign-in path is WorkOS AuthKit through
     * the shared Albert Pass WorkOS application: Hookline Review has no
     * WorkOS application of its own, it registers only its own callback URL
     * under Albert Pass.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Start the WorkOS AuthKit sign-in flow. A missing or placeholder client
     * ID, or an unregistered redirect URL, is reported to the user instead of
     * sending them to WorkOS to fail there.
     */
    public function login(): RedirectResponse
    {
        if (! $this->workos->isConfigured()) {
            return redirect()->route('login')->with(
                'error',
                'Sign-in is not configured for this app yet. Copy .env.example to .env and set WORKOS_CLIENT_ID (client_...) and WORKOS_API_KEY from the shared Albert Pass WorkOS application, then sign in again.'
            );
        }

        if ((string) config('workos.redirect_url') === '') {
            return redirect()->route('login')->with(
                'error',
                'This app has no callback URL registered with Albert Pass. Set WORKOS_REDIRECT_URL in .env to the URL you registered under the shared WorkOS application, then sign in again.'
            );
        }

        return redirect($this->workos->authorizeUrl());
    }

    /**
     * WorkOS redirects back here after sign-in. Exchange the code for the
     * WorkOS identity, create or update the hookline_users row, make sure the
     * app profile row exists, and start a Laravel session.
     */
    public function callback(Request $request): RedirectResponse
    {
        $code = $request->query('code');

        if (! $code) {
            return redirect()->route('login')
                ->with('error', 'Sign-in was not completed. Please try again.');
        }

        try {
            $identity = $this->workos->userFromCode($code);
        } catch (\Throwable $e) {
            // WorkOS rejected the code (expired, already used, or this app is
            // not registered under Albert Pass). Say so and send the user back
            // to sign in rather than failing the page.
            return redirect()->route('login')
                ->with('error', 'WorkOS could not verify this sign-in: '.$e->getMessage().'. Sign in again to try once more.');
        }

        $user = User::updateOrCreate(
            ['workos_id' => $identity['id']],
            [
                'name' => $identity['name'],
                'email' => $identity['email'],
            ],
        );

        $user->ensureProfile();

        Auth::login($user, remember: true);

        // Reviewers land in the queue; everyone else lands on the dashboard.
        return redirect()->intended($user->isReviewer() ? route('queue') : route('dashboard'));
    }

    /**
     * Sign out locally and return to the landing page.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
