<?php

namespace App\Http\Controllers;

use App\Models\LearningUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use WorkOS\UserManagement;
use WorkOS\WorkOS;

class AuthController extends Controller
{
    /**
     * Show the sign-in page. The only sign-in path is WorkOS AuthKit
     * through the shared Albert Pass application.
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
     * installed workos-php in vendor/.)
     */
    public function login(): RedirectResponse
    {
        WorkOS::setApiKey(config('workos.api_key'));
        WorkOS::setClientId(config('workos.client_id'));

        $userManagement = new UserManagement;

        $url = $userManagement->getAuthorizationUrl(
            config('workos.redirect_url'),
            null, // state
            'authkit',
        );

        return redirect($url);
    }

    /**
     * WorkOS redirects back here after sign-in. Exchange the code for a
     * user, create or link the `learning_users` row, and start a Laravel
     * session. Reviewers are assigned from REVIEWER_EMAILS.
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

        $userManagement = new UserManagement;

        try {
            $authResponse = $userManagement->authenticateWithCode(
                config('workos.client_id'),
                $code,
            );
        } catch (\Throwable $e) {
            Log::warning('WorkOS sign-in failed: '.$e->getMessage());

            return redirect()->route('login')
                ->with('error', 'Sign-in failed. Try again or contact support.');
        }

        $workosUser = $authResponse->user;

        $name = trim(($workosUser->firstName ?? '').' '.($workosUser->lastName ?? ''));

        $user = LearningUser::updateOrCreate(
            ['workos_user_id' => $workosUser->id],
            [
                'name' => $name !== '' ? $name : $workosUser->email,
                'email' => $workosUser->email,
                'role' => $this->isReviewerEmail($workosUser->email) ? 'reviewer' : 'learner',
            ],
        );

        Auth::login($user, remember: true);

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Sign out locally. SprintLoop stores no WorkOS session, so there is
     * no WorkOS session to revoke here.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    protected function isReviewerEmail(?string $email): bool
    {
        if ($email === null) {
            return false;
        }

        $reviewers = array_map('strtolower', array_filter(
            array_map('trim', explode(',', (string) config('factory.reviewers'))),
            fn (string $value) => $value !== ''
        ));

        return in_array(strtolower($email), $reviewers, true);
    }
}
