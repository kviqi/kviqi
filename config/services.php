<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    /* Cloudflare Web Analytics; no token, no analytics script. */
    'cloudflare_web_analytics' => [
        'token' => env('CLOUDFLARE_WEB_ANALYTICS_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /* Outside MCP servers agents use through the tool gateway. A self-hosted install may allow local and private addresses. */
    'mcp_connections' => [
        'allow_private_addresses' => (bool) env('MCP_CONNECTIONS_ALLOW_PRIVATE_ADDRESSES', false),
    ],

    /* Where releases are published (`php artisan kviqi:publish-release`), and the email on their commits. */
    'kviqi_public' => [
        'repo' => env('KVIQI_PUBLIC_REPO', 'kviqi/kviqi'),
        'email' => env('KVIQI_PUBLIC_EMAIL', 'noreply@kviqi.com'),
        'token' => env('KVIQI_PUBLIC_TOKEN'),
    ],

    'kviqi_releases' => [
        'url' => env('KVIQI_RELEASES_URL', 'https://github.com/kviqi/runtime/releases/latest/download'),
    ],

    /* Greptile's API, read with a stack's own key to show Greptile's pull request reviews. */
    'greptile' => [
        'url' => env('GREPTILE_API_URL', 'https://api.greptile.com'),
    ],

];
