<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WorkOS AuthKit (shared Albert Pass application)
    |--------------------------------------------------------------------------
    |
    | All factory apps sign in through the one Albert Pass WorkOS application.
    | This app registers only its own redirect URL under it:
    |   WORKOS_CALLBACK_URL = APP_URL/auth/callback/second-act
    | which must match the Redirect URL in the WorkOS dashboard exactly.
    |
    */

    'client_id' => env('WORKOS_CLIENT_ID'),

    'api_key' => env('WORKOS_API_KEY'),

    'redirect_url' => env('WORKOS_CALLBACK_URL', env('APP_URL').'/auth/callback/second-act'),

];
