<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Model Namespaces
    |--------------------------------------------------------------------------
    |
    | This array defines the namespaces where VarQL should look for models.
    |
    */
    'namespaces' => [
        'App\\Models\\',
    ],

    /*
    |--------------------------------------------------------------------------
    | Sensitive Fields
    |--------------------------------------------------------------------------
    |
    | These fields will be automatically excluded from any VarQL query
    | to ensure security and privacy.
    |
    */
    'sensitive_fields' => [
        'password',
        'remember_token',
        'password_hash',
        'secret',
        'api_token',
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Connection
    |--------------------------------------------------------------------------
    |
    | You can specify a custom database connection to be used by VarQL.
    | If null, the default database connection will be used.
    |
    */
    'connection' => null,

    /*
    |--------------------------------------------------------------------------
    | Caching
    |--------------------------------------------------------------------------
    |
    | VarQL can cache the table schema (column listing) to improve performance.
    | Set 'cache_ttl' to 0 to disable caching.
    |
    */
    'cache_ttl' => 3600,

    /*
    |--------------------------------------------------------------------------
    | Global Query Limits
    |--------------------------------------------------------------------------
    |
    | To prevent accidental large data transfers, you can set a maximum number
    | of results that can be returned in a single request.
    |
    */
    'max_results' => 100,
];
