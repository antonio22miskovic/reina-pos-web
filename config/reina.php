<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identidad de marca
    |--------------------------------------------------------------------------
    */
    'brand' => [
        'name'        => env('REINA_BRAND_NAME', 'Reina POS'),
        'tagline'     => env('REINA_BRAND_TAGLINE', 'El POS que tu negocio necesita para escalar sin perder el control.'),
        'support_email' => env('REINA_SUPPORT_EMAIL', 'soporte@reina-pos.com'),
        'finance_email' => env('REINA_FINANCE_EMAIL', 'finance@reina-pos.com'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Licenciamiento
    |--------------------------------------------------------------------------
    */
    'license' => [
        // Secreto HS256 para firmar * las *_key. Generar con: php artisan key:generate --show
        'secret' => env('REINA_LICENSE_SECRET'),
        // Duración por defecto del trial en días.
        'trial_duration_days' => (int) env('REINA_TRIAL_DURATION_DAYS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Software desktop (externo)
    |--------------------------------------------------------------------------
    */
    'desktop' => [
        // URL externa donde está alojado el instalador .exe.
        'download_url' => env('REINA_DESKTOP_DOWNLOAD_URL'),
        // Expiración del magic link de descarga en horas.
        'magic_link_ttl_hours' => (int) env('REINA_MAGIC_LINK_TTL_HOURS', 24),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pasarelas de pago
    |--------------------------------------------------------------------------
    */
    'gateways' => [
        'stripe' => [
            'public_key'      => env('STRIPE_PUBLIC_KEY'),
            'secret_key'      => env('STRIPE_SECRET_KEY'),
            'webhook_secret'  => env('STRIPE_WEBHOOK_SECRET'),
        ],
        'binance' => [
            'api_key'        => env('BINANCE_PAY_KEY'),
            'api_secret'     => env('BINANCE_PAY_SECRET'),
            'merchant_id'    => env('BINANCE_PAY_MERCHANT_ID'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Feature flags de pagos
    |--------------------------------------------------------------------------
    | live=false (default en dev/CI): los SDKs NO llaman a APIs reales. Las
    | Actions devuelven URLs/clientes deterministas para tests.
    | live=true: SDKs en modo productivo (claves desde env).
    */
    'payments' => [
        'live' => (bool) env('REINA_PAYMENTS_LIVE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagos manuales — Pago Móvil / Zelle
    |--------------------------------------------------------------------------
    */
    'manual_payments' => [
        // Horas hasta que un pago pendiente de revisión expira automáticamente.
        'expiration_hours' => (int) env('REINA_MANUAL_PAYMENT_EXPIRATION_HOURS', 48),
        // Datos bancarios que el usuario ve en el modal.
        'bank_instructions' => [
            'pago_movil' => [
                'bank'       => env('REINA_PM_BANK', ''),
                'phone'      => env('REINA_PM_PHONE', ''),
                'id_number'  => env('REINA_PM_ID', ''),
                'holder'     => env('REINA_PM_HOLDER', ''),
            ],
            'zelle' => [
                'email'      => env('REINA_ZELLE_EMAIL', ''),
                'holder'     => env('REINA_ZELLE_HOLDER', ''),
            ],
        ],
    ],

];