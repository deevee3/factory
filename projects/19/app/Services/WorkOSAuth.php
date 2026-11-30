<?php

namespace App\Services;

use WorkOS\UserManagement;
use WorkOS\WorkOS;

/**
 * The shared Albert Pass WorkOS application. Hookline Review has no WorkOS
 * application of its own: it only registers its own callback/redirect URL
 * under Albert Pass, so the client ID and API key come from env.
 *
 * workos-php 4.x has no `new WorkOS($apiKey)` constructor and no
 * `->userManagement` property: WorkOS is a static config holder and
 * UserManagement is instantiated directly (verified against the installed
 * workos-php in vendor/).
 */
class WorkOSAuth
{
    public function isConfigured(): bool
    {
        $clientId = (string) config('workos.client_id');
        $apiKey = (string) config('workos.api_key');

        return str_starts_with($clientId, 'client_')
            && $apiKey !== ''
            && ! str_contains($clientId, 'replace_with_');
    }

    /**
     * The AuthKit sign-in URL for this app's registered redirect URL.
     */
    public function authorizeUrl(): string
    {
        WorkOS::setApiKey(config('workos.api_key'));
        WorkOS::setClientId(config('workos.client_id'));

        return (new UserManagement())->getAuthorizationUrl(
            config('workos.redirect_url'),
            null, // state
            'authkit',
        );
    }

    /**
     * Exchange the AuthKit code WorkOS sent back for the signed-in identity.
     *
     * @return array{id: string, name: string, email: string}
     */
    public function userFromCode(string $code): array
    {
        WorkOS::setApiKey(config('workos.api_key'));
        WorkOS::setClientId(config('workos.client_id'));

        $authResponse = (new UserManagement())->authenticateWithCode(
            config('workos.client_id'),
            $code,
        );

        $user = $authResponse->user;
        $name = trim(($user->firstName ?? '').' '.($user->lastName ?? ''));

        return [
            'id' => $user->id,
            'name' => $name !== '' ? $name : $user->email,
            'email' => $user->email,
        ];
    }
}
