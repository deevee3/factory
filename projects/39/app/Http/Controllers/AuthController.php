<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use WorkOS\UserManagement;
use WorkOS\WorkOS;

class AuthController extends Controller
{
    /**
     * Sign-in page. Sign-in itself is WorkOS AuthKit, and every factory app
     * uses the one shared Albert Pass WorkOS application: this app supplies
     * only its own redirect URL, never its own client id or API key.
     */
    public function showLoginForm()
    {
        return view('auth/login');
    }

    public function login()
    {
        $clientId = config('workos.client_id');
        $apiKey = config('workos.api_key');
        $redirect = config('workos.redirect_url');

        if (! $clientId || ! $apiKey || str_contains($clientId, 'replace_with')) {
            return redirect('/login')->with('error', 'Sign-in is not configured yet. Set WORKOS_CLIENT_ID, WORKOS_API_KEY (the shared Albert Pass values) and WORKOS_REDIRECT_URL in .env.');
        }

        WorkOS::setApiKey($apiKey);
        WorkOS::setClientId($clientId);

        $url = (new UserManagement())->getAuthorizationUrl(
            $redirect,
            config('app.name'),
            'authkit',
        );

        return redirect($url);
    }

    public function callback(Request $request)
    {
        $code = $request->get('code');

        if (! $code) {
            return redirect('/login')->with('error', 'Sign-in needs a WorkOS authorization code. Go through Albert Pass and try again.');
        }

        try {
            WorkOS::setApiKey(config('workos.api_key'));
            WorkOS::setClientId(config('workos.client_id'));

            $response = (new UserManagement())->authenticateWithCode(
                config('workos.client_id'),
                $code,
                $request->ip(),
                $request->userAgent(),
            );

            $workosUser = $response->user;
        } catch (\Throwable $e) {
            return redirect('/login')->with('error', 'WorkOS sign-in failed: '.$e->getMessage());
        }

        $user = User::firstOrCreate(
            ['workos_user_id' => $workosUser->id],
            [
                'email' => $workosUser->email,
                'name' => trim(($workosUser->firstName ?? '').' '
                    .($workosUser->lastName ?? '')) ?: ($workosUser->email ?? 'Reader'),
            ],
        );

        // First session for this user gets their own settings row.
        $user->preferences();

        return redirect('/dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
