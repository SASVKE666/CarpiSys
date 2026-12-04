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

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Puerto local donde cloudflared publica su información (scripts\iniciar-remoto.bat lo fija en 20241).
    'cloudflared' => [
        'metrics_port' => env('CLOUDFLARED_METRICS_PORT', 20241),
    ],

    // Red WiFi propia de la computadora (scripts\iniciar-sin-internet.bat), para usar CarpiSys
    // sin router ni internet. El script crea la contraseña la primera vez y la guarda en .env.
    // 192.168.137.1 es la dirección que Windows le da a la computadora en su zona con cobertura.
    'red_propia' => [
        'nombre' => env('CARPISYS_RED_NOMBRE'),
        'clave'  => env('CARPISYS_RED_CLAVE'),
        'ip'     => env('CARPISYS_RED_IP', '192.168.137.1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
