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

    // AI gratis untuk ringkasan rapat (Google AI Studio). Isi GEMINI_API_KEY di .env
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-4-hydrogen'),
        'revision' => env('GEMINI_API_REVISION', '2026-05-20'),
        // Model cadangan (pisah koma) kalau model utama sibuk/kuota habis.
        // Urutkan dari yang jatah gratisnya paling besar (cek AI Studio > Rate Limit).
        'model_cadangan' => env('GEMINI_MODEL_CADANGAN', 'gemini-3.8-flash,gemini-3.5-flash-lite'),
        'ca_bundle' => env('GEMINI_CA_BUNDLE'), // opsional: path cacert.pem
    ],

    // Cadangan terakhir khusus ringkasan teks (gratis). Isi GROQ_API_KEY di .env
    'groq' => [
        'key' => env('GROQ_API_KEY'),
        'model' => env('GROQ_MODEL', 'openai/gpt-oss-20b'),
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

];