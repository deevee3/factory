<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WorkOS AuthKit (Albert Pass by Glenride)
    |--------------------------------------------------------------------------
    |
    | Every factory app shares the one Albert Pass WorkOS application: no
    | per-app WorkOS application, client id, or API key. This app registers
    | only its own callback URL under Albert Pass, which is the PRD's
    | /auth/workos/callback. The URL must match WORKOS_CALLBACK_URL exactly.
    |
    | The session is Laravel's own encrypted session cookie; the app stores no
    | WorkOS access/refresh tokens and uses no WorkOS sealed session.
    |
    */

    'client_id' => env('WORKOS_CLIENT_ID'),

    'api_key' => env('WORKOS_API_KEY'),

    'callback_url' => env('WORKOS_CALLBACK_URL', env('APP_URL').'/auth/workos/callback'),

    /*
    | Kept as an alias so the shared Albert Pass redirect list and any tooling
    | that still says "redirect url" point at the same place.
    */
    'redirect_url' => env('WORKOS_CALLBACK_URL', env('APP_URL').'/auth/workos/callback'),

];
