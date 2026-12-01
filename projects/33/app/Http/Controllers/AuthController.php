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
     * the shared Albert Pass application.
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
     * UserManagement is instantiated directly.
     */
    public function login(): RedirectResponse
    {
        if (! $this->workosConfigured()) {
            return redirect()->route('login')
                ->with('error', 'Sign-in is not configured yet. Set WORKOS_CLIENT_ID and WORKOS_API_KEY for the shared Albert Pass WorkOS application in .env.');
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
     * create or update the local record, and start a Laravel session. A failed
     * exchange lands the visitor back on the sign-in page with the reason.
     */
    public function callback(Request $request): RedirectResponse
    {
        $code = $request->query('code');

        if (! $code) {
            return redirect()->route('login')
                ->with('error', 'Sign-in was not completed. Please try again.');
        }

        if (! $this->workosConfigured()) {
            return redirect()->route('login')
                ->with('error', 'Sign-in is not configured yet. Set WORKOS_CLIENT_ID and WORKOS_API_KEY in .env.');
        }

        WorkOS::setApiKey(config('workos.api_key'));
        WorkOS::setClientId(config('workos.client_id'));

        try {
            $authResponse = (new UserManagement())->authenticateWithCode(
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
     * Sign out locally. ToolRank keeps no WorkOS session, so there is no
     * WorkOS-side session to revoke here.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function workosConfigured(): bool
    {
        $clientId = (string) config('workos.client_id');
        $apiKey = (string) config('workos.api_key');

        return $clientId !== ''
            && $apiKey !== ''
            && ! str_contains($clientId, 'replace_with_')
            && ! str_contains($apiKey, 'replace_with_');
    }
}
