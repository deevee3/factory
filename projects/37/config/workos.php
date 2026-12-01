<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WorkOS AuthKit
    |--------------------------------------------------------------------------
    |
    | Sign-in goes through WorkOS AuthKit (social login, magic links,
    | passkeys, SSO). Values come from the WorkOS dashboard (API Keys and
    | Redirects). The redirect URL registered in WorkOS must match
    | WORKOS_REDIRECT_URL exactly.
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

    /*
     | UndoLedger signs in through the shared Albert Pass WorkOS application:
     | WORKOS_CLIENT_ID and WORKOS_API_KEY are shared by every factory app.
     | Only the callback/redirect URL belongs to this app, which is why the
     | PRD names it UNDO_LEDGER_WORKOS_CALLBACK_URL.
     */

    'client_id' => env('WORKOS_CLIENT_ID'),

    'api_key' => env('WORKOS_API_KEY'),

    'redirect_url' => env(
        'UNDO_LEDGER_WORKOS_CALLBACK_URL',
        env('WORKOS_REDIRECT_URL', env('UNDO_LEDGER_URL', env('APP_URL', 'http://localhost:8000')).'/authenticate')
    ),

];
