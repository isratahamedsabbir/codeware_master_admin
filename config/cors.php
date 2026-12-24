<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // Only the storefront / Next.js frontend and the panel may call the API from a
    // browser. Extra origins: CORS_ALLOWED_ORIGINS=https://a.com,https://b.com
    'allowed_origins' => array_values(array_unique(array_filter(array_map('trim', array_merge(
        [env('FRONTEND_URL', 'http://localhost:3000'), env('APP_URL')],
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', '')),
    ))))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Requested-With', 'X-XSRF-TOKEN', 'X-CSRF-TOKEN'],

    'exposed_headers' => [],

    'max_age' => 600,

    'supports_credentials' => false,

];
