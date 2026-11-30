<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WorkOS AuthKit — shared Albert Pass application
    |--------------------------------------------------------------------------
    |
    | Sign-in goes through WorkOS AuthKit using the ONE shared Albert Pass
    | application (Albert Pass by Glenride). Hookline Review has no WorkOS
    | application of its own: it reuses the shared client id and API key and
    | registers only its own callback URL under Albert Pass.
    |
    | WORKOS_CALLBACK_URL must match the redirect URL registered in the WorkOS
    | dashboard exactly. The kit keeps the session in Laravel's own encrypted
    | session cookie and stores no WorkOS access/refresh tokens.
    |
    */

    'client_id' => env('WORKOS_CLIENT_ID'),

    'api_key' => env('WORKOS_API_KEY'),

    'redirect_url' => env('WORKOS_CALLBACK_URL', env('WORKOS_REDIRECT_URL', env('APP_URL').'/authenticate')),

];
