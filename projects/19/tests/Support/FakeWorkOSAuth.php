<?php

namespace Tests\Support;

use App\Services\WorkOSAuth;

/**
 * Test double for the shared Albert Pass WorkOS client. It never touches the
 * network: the app talks to WorkOS itself, tests use this to exercise the
 * callback and the failure path.
 */
class FakeWorkOSAuth extends WorkOSAuth
{
    public function isConfigured(): bool
    {
        return true;
    }

    public function authorizeUrl(): string
    {
        return 'https://api.workos.com/user_management/authorize?client_id=client_01FakeAlbertPass&redirect_uri='.
            urlencode(config('workos.redirect_url')).'&response_type=select&provider=authkit';
    }

    public function userFromCode(string $code): array
    {
        if ($code === 'reject') {
            throw new \Exception('WorkOS rejected the sign-in code');
        }

        $id = 'user_workos_'.$code;

        return [
            'id' => $id,
            'name' => ucfirst(str_replace('_', ' ', $code)).' Signer',
            'email' => $id.'@example.com',
        ];
    }
}
