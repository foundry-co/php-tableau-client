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
    | or https://tableau.internal.example.com. See "Obtaining your Tableau
    | credentials" in the README for exactly where to find this.
    |
    */
    'server_url' => env('TABLEAU_SERVER_URL', ''),

    /*
    |--------------------------------------------------------------------------
    | REST API Version
    |--------------------------------------------------------------------------
    |
    | The Tableau REST API version to target, e.g. "3.24". See the README
    | for how to confirm which version your server supports.
    |
    */
    'api_version' => env('TABLEAU_API_VERSION', '3.24'),

    /*
    |--------------------------------------------------------------------------
    | Site
    |--------------------------------------------------------------------------
    |
    | The site's "contentUrl" segment, e.g. "marketing" for a site reachable
    | at https://server/#/site/marketing. Use an empty string for the
    | Default site.
    |
    */
    'site_content_url' => env('TABLEAU_SITE', ''),

    /*
    |--------------------------------------------------------------------------
    | Connected App (Direct Trust) — preferred for server-to-server/service use
    |--------------------------------------------------------------------------
    |
    | Authenticates by minting a short-lived signed JWT, impersonating
    | `connected_app_user`. Takes priority over the PAT and username/password
    | options below if all four values are set. See the README for
    | step-by-step instructions on creating a Connected App.
    |
    | `connected_app_scopes` must list real Tableau scope names, e.g.
    | "tableau:content:read,tableau:users:create,tableau:permissions:update".
    | There is no generic "content:write" scope — writes are scoped per
    | content type/action (tableau:users:create, tableau:datasources:update,
    | tableau:permissions:update, etc). A scoped token that's missing the
    | scope for an endpoint gets a 401 (not 403) even though sign-in
    | succeeded, which reads like a credentials problem rather than a
    | missing-scope one. See the README's "Connected App scopes" section
    | and https://help.tableau.com/current/online/en-us/connected_apps_scopes.htm
    |
    */
    'connected_app_client_id' => env('TABLEAU_CONNECTED_APP_CLIENT_ID'),
    'connected_app_secret_id' => env('TABLEAU_CONNECTED_APP_SECRET_ID'),
    'connected_app_secret_value' => env('TABLEAU_CONNECTED_APP_SECRET_VALUE'),
    'connected_app_user' => env('TABLEAU_CONNECTED_APP_USER'),
    'connected_app_scopes' => array_filter(explode(',', (string) env('TABLEAU_CONNECTED_APP_SCOPES', 'tableau:content:read'))),

    /*
    |--------------------------------------------------------------------------
    | Personal Access Token
    |--------------------------------------------------------------------------
    |
    | Generated from a user's account settings in Tableau. See the README
    | for step-by-step instructions.
    |
    */
    'token_name' => env('TABLEAU_PAT_NAME'),
    'token_secret' => env('TABLEAU_PAT_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Username / Password (fallback)
    |--------------------------------------------------------------------------
    |
    | Only used if neither a Connected App nor a Personal Access Token is
    | configured above. Tableau is deprecating this auth method for most
    | deployments — prefer a Connected App or PAT.
    |
    */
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
    'max_retries' => (int) env('TABLEAU_MAX_RETRIES', 2),
    'retry_delay_ms' => (int) env('TABLEAU_RETRY_DELAY_MS', 250),
    'user_agent' => env('TABLEAU_USER_AGENT', 'foundry-co/tableau-api'),
];
