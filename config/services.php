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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'ms_graph' => [
        'tenant_id' => env('MS_TENANT_ID'),
        'client_id' => env('MS_CLIENT_ID'),
        'client_secret' => env('MS_CLIENT_SECRET'),
        'scope' => env('MS_GRAPH_SCOPE', 'https://graph.microsoft.com/.default'),
    ],

    'zoom' => [
        'business' => [
            'client_id' => env('ZOOM_BUSINESS_CLIENT_ID'),
            'client_secret' => env('ZOOM_BUSINESS_CLIENT_SECRET'),
            'account_id' => env('ZOOM_BUSINESS_ACCOUNT_ID'),
        ],
        'pro' => [
            'client_id' => env('ZOOM_PRO_CLIENT_ID'),
            'client_secret' => env('ZOOM_PRO_CLIENT_SECRET'),
            'account_id' => env('ZOOM_PRO_ACCOUNT_ID'),
        ],
    ],

    'whatsapp' => [
        'url' => env('WHATSAPP_URL'),

        'api_key' => env('WHATSAPP_API_KEY'),

        'session' => env(
            'WHATSAPP_SESSION',
            'default'
        ),
    ],

    // WPS tenant app: its permit QR links (/showsik|showsimkb|showsia/{hash}) use its own hashid salt + min length
    'wps' => [
        'hashids_salt' => env('WPS_HASHIDS_SALT'),
        'hashids_length' => 8,
        // base address of the WPS tenant app, for links in notifications sent to tenants
        'url' => env('WPS_URL', 'http://localhost:8003'),
    ],
];
