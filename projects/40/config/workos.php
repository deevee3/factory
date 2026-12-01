<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WorkOS AuthKit — the shared Albert Pass application
    |--------------------------------------------------------------------------
    |
    | Sign-in goes through WorkOS AuthKit (social login, magic links,
    | passkeys, SSO), using the ONE shared Albert Pass WorkOS application:
    | WORKOS_CLIENT_ID and WORKOS_API_KEY are the same for every factory
    | app. This app registers only its own callback URL under Albert Pass,
    | and WORKOS_CALLBACK_URL must match that registered URL exactly.
    |
    | The kit keeps the session in Laravel's own encrypted session
    | cookie. It stores no WorkOS access/refresh tokens, so there is no
    | sealed-session cookie password to set. An app that needs to
    | validate a WorkOS sealed session directly can use
    | UserManagement::loadSealedSession() /
    | UserManagement::authenticateWithSessionCookie() with its own
    | cookie password.
    |
    */

    'client_id' => env('WORKOS_CLIENT_ID'),

    'api_key' => env('WORKOS_API_KEY'),

    'redirect_url' => env('WORKOS_CALLBACK_URL', env('APP_URL').'/authenticate'),

];
