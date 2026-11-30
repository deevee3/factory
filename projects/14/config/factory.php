<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Shared database (iMac-hosted Postgres)
    |--------------------------------------------------------------------------
    |
    | The factory backend is ONE shared database hosted on the iMac. This app
    | connects to it or disconnects from it at will:
    |
    |   SHARED_DB_ENABLED=true  -> connect to the shared database.
    |   SHARED_DB_ENABLED=false -> run disconnected on local SQLite.
    |
    | The app only connects. It never installs, starts, or manages the
    | database server.
    |
    */

    'shared_db_enabled' => (bool) env('SHARED_DB_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Per-app schema (namespacing)
    |--------------------------------------------------------------------------
    |
    | One Confident Pick's namespace inside the shared database: DB_SCHEMA.
    | All of its tables (recommender_*) live in that schema, so apps sharing
    | one database never collide.
    |
    */

    'schema' => env('DB_SCHEMA', 'one_confident_pick'),

    /*
    |--------------------------------------------------------------------------
    | App slug
    |--------------------------------------------------------------------------
    */

    'slug' => env('APP_SLUG', 'one-confident-pick'),

];
