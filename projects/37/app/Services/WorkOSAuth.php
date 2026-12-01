<?php

namespace App\Services;

use WorkOS\UserManagement;
use WorkOS\WorkOS;

/*
 * Sign-in through the shared Albert Pass WorkOS application. Every factory app
 * uses the same client id and API key; this app registers only its own
 * redirect URL under Albert Pass.
 *
 * The call shapes below were verified against the installed workos-php SDK:
 * WorkOS is a static config holder, UserManagement is instantiated directly,
 * and getAuthorizationUrl / authenticateWithCode take positional arguments.
 */
class WorkOSAuth
{
    public function isConfigured(): bool
    {
        $clientId = (string) config('workos.client_id');
        $apiKey = (string) config('workos.api_key');

        return $clientId !== ''
            && $apiKey !== ''
            && ! str_contains($clientId, 'your_')
            && ! str_contains($apiKey, '<');
    }

    public function signInUrl(): string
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
     * Exchange the WorkOS authorization code for the user identity.
     * Returns ['workos_id' => ..., 'email' => ..., 'name' => ...].
     */
    public function userFromAuthorizationCode(string $code): array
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
            'workos_id' => $user->id,
            'email' => $user->email,
            'name' => $name !== '' ? $name : $user->email,
        ];
    }
}
