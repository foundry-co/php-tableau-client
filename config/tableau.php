<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Server URL
    |--------------------------------------------------------------------------
    |
    | The base URL of your Tableau Server or Tableau Cloud pod, without a
    | trailing slash or /api/... suffix, e.g. https://10ay.online.tableau.com
    | or https://tableau.internal.example.com.
    |
    */
    'server_url' => env('TABLEAU_SERVER_URL', ''),

    /*
    |--------------------------------------------------------------------------
    | REST API Version
    |--------------------------------------------------------------------------
    */
    'api_version' => env('TABLEAU_API_VERSION', '3.24'),

    /*
    |--------------------------------------------------------------------------
    | Site Content URL
    |--------------------------------------------------------------------------
    |
    | The site's "contentUrl" segment, e.g. "marketing" for a site reachable
    | at https://server/#/site/marketing. Use an empty string for Default.
    |
    */
    'site_content_url' => env('TABLEAU_SITE_CONTENT_URL', ''),

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    |
    | Prefer a Personal Access Token. Username/password is supported as a
    | fallback but is deprecated by Tableau for most deployments.
    |
    */
    'token_name' => env('TABLEAU_TOKEN_NAME'),
    'token_secret' => env('TABLEAU_TOKEN_SECRET'),

    'username' => env('TABLEAU_USERNAME'),
    'password' => env('TABLEAU_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | HTTP Behavior
    |--------------------------------------------------------------------------
    */
    'timeout' => (int) env('TABLEAU_TIMEOUT', 30),
    'connect_timeout' => (int) env('TABLEAU_CONNECT_TIMEOUT', 10),
    'verify_ssl' => (bool) env('TABLEAU_VERIFY_SSL', true),
    'retry_times' => (int) env('TABLEAU_RETRY_TIMES', 2),
    'retry_milliseconds' => (int) env('TABLEAU_RETRY_MILLISECONDS', 250),
    'user_agent' => env('TABLEAU_USER_AGENT', 'foundry-co/tableau-api'),
];
