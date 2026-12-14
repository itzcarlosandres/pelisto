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

    'tmdb' => [
        'key' => env('TMDB_API_KEY'),
        'language' => env('TMDB_LANGUAGE', 'es-MX'),
        'region' => env('TMDB_REGION', 'MX'),
        'base_url' => env('TMDB_BASE_URL', 'https://api.themoviedb.org/3'),
        'image_base_url' => env('TMDB_IMAGE_BASE_URL', 'https://image.tmdb.org/t/p'),
    ],

    'imdb' => [
        'suggestion_url' => env('IMDB_SUGGESTION_URL', 'https://v3.sg.media-imdb.com/suggestion'),
        'meta_url' => env('IMDB_META_URL', 'https://v3-cinemeta.strem.io/meta/movie'),
        'series_meta_url' => env('IMDB_SERIES_META_URL', 'https://v3-cinemeta.strem.io/meta/series'),
        'image_url' => env('IMDB_IMAGE_URL', 'https://images.metahub.space'),
    ],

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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'nowpayments' => [
        'base_url' => env('NOWPAYMENTS_BASE_URL', 'https://api.nowpayments.io/v1'),
        'sandbox_url' => env('NOWPAYMENTS_SANDBOX_URL', 'https://api-sandbox.nowpayments.io/v1'),
    ],

    'deepseek' => [
        'base_url' => env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com'),
        'model' => env('DEEPSEEK_MODEL', 'DeepSeek-V4.1-Flash-1017'),
    ],

];
