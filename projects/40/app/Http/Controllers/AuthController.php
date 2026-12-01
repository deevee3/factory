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
     * UserManagement is instantiated directly. (Verified against the
     * installed workos-php 4.32.0.)
     */
    public function login(): RedirectResponse
    {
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
     * user, create or update the app user record (PRD's tether_users), and
     * start a Laravel session. Den staff on the STAFF_EMAILS allowlist get
     * the role that unlocks the admin review page.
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

        $user = $this->provisionUser([
            'id' => $authResponse->user->id,
            'email' => $authResponse->user->email,
            'first_name' => $authResponse->user->firstName,
            'last_name' => $authResponse->user->lastName,
        ]);

        Auth::login($user, remember: true);

        return redirect()->intended(route('dashboard'));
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

    /**
     * Create or update the app user for a WorkOS profile (PRD tether_users).
     * Den staff on the STAFF_EMAILS allowlist get the role that unlocks the
     * admin review page; everyone else starts on the Free plan.
     */
    public function provisionUser(array $profile): User
    {
        $name = trim(($profile['first_name'] ?? '').' '.($profile['last_name'] ?? ''));

        // fresh() so the caller sees the stored row, including the plan and
        // subscription defaults the migration sets.
        return User::updateOrCreate(
            ['workos_id' => $profile['id']],
            [
                'name' => $name !== '' ? $name : ($profile['email'] ?? ''),
                'email' => $profile['email'],
                'role' => $this->isStaffEmail($profile['email']) ? 'staff' : 'user',
            ],
        )->fresh();
    }

    /**
     * Is this email on the Den staff allowlist (STAFF_EMAILS)?
     */
    private function isStaffEmail(?string $email): bool
    {
        if ($email === null) {
            return false;
        }

        $allowlist = array_map(
            'trim',
            explode(',', (string) config('factory.staff_emails')),
        );

        return in_array(strtolower(trim($email)), array_map('strtolower', $allowlist), true);
    }
}
