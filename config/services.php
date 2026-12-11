<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Jeton GitHub facultatif, en lecture seule (fine-grained, « Public repositories »).
    // Il ne sert qu'à relever la limite de requêtes de la synchronisation.
    'github' => [
        'token' => env('GITHUB_TOKEN'),
    ],

    // Secret partagé avec le bot Discord (PORTAL_SECRET côté bot), 32 caractères
    // minimum. Vide : les points d'entrée /api/integrations/discord/* répondent 404.
    'discord_bot' => [
        'secret' => env('PORTAL_BOT_SECRET'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
