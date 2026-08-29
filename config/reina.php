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
    | Licenciamiento (JWT RS256)
    |--------------------------------------------------------------------------
    | Las licencias se firman con RSA 2048-bit usando una clave privada RSA
    | cuyo PEM se carga desde env (REINA_LICENSE_PRIVATE_KEY) o desde
    | storage/private.key como fallback local.
    |
    | El desktop verifica los JWT con la clave pública correspondiente
    | (public.key) que viene embebida en el instalador.
    */
    'license' => [
        // PEM privado (multiline). En Railway se monta como env var.
        'private_key_pem' => env('REINA_LICENSE_PRIVATE_KEY')
            ?: (file_exists(storage_path('private.key')) ? file_get_contents(storage_path('private.key')) : null),

        // PEM público (sólo para tests / verificación en backend).
        'public_key_pem' => env('REINA_LICENSE_PUBLIC_KEY')
            ?: (file_exists(storage_path('public.key')) ? file_get_contents(storage_path('public.key')) : null),

        // Issuer del JWT (standard claim `iss`).
        'issuer' => env('REINA_LICENSE_ISSUER', 'reina-pos-licensing'),

        // Algoritmo de firma.
        'algorithm' => 'RS256',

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