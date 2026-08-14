<?php

declare(strict_types=1);

use App\Services\BinancePayClient;

beforeEach(function () {
    config(['reina.payments.live' => false]);
});

it('devuelve respuesta mockeada cuando live=false', function () {
    $result = app(BinancePayClient::class)->createOrder([
        'merchant_trade_no' => 'TEST-001',
        'total_fee'         => 149.00,
        'currency'          => 'USDT',
        'product_name'      => 'Reina POS — Licencia de por vida',
    ]);

    expect($result)->toHaveKeys(['prepay_id', 'order_id', 'checkout_url', 'expire_time']);
    expect($result['checkout_url'])->toContain('https://pay.binance.com/checkout/mock/');
    expect($result['prepay_id'])->toStartWith('MOCK-BINANCE-');
    expect($result['expire_time'])->toBeGreaterThan(time());
});

it('lanza RuntimeException cuando live=true pero faltan credenciales', function () {
    config(['reina.payments.live' => true]);
    config(['reina.gateways.binance.api_key' => '']);
    config(['reina.gateways.binance.api_secret' => '']);
    config(['reina.gateways.binance.merchant_id' => '']);

    expect(fn () => app(BinancePayClient::class)->createOrder([
        'merchant_trade_no' => 'TEST-002',
        'total_fee'         => 149,
        'currency'          => 'USDT',
        'product_name'      => 'Reina POS',
    ]))->toThrow(RuntimeException::class, 'no está configurado');
});

it('llama a la API real cuando live=true y credenciales están configuradas', function () {
    config(['reina.payments.live' => true]);
    config([
        'reina.gateways.binance.api_key' => 'fake-key',
        'reina.gateways.binance.api_secret' => 'fake-secret',
        'reina.gateways.binance.merchant_id' => '12345',
    ]);

    Http::fake([
        'bpay-webapi.binance.com/*' => Http::response([
            'status' => 'SUCCESS',
            'code'   => '000000',
            'data'   => [
                'prepayId'   => 'BIN-PREPAY-XYZ',
                'checkoutUrl' => 'https://pay.binance.com/checkout/BIN-PREPAY-XYZ',
                'expireTime' => 1700000000000,
            ],
        ], 200),
    ]);

    $result = app(BinancePayClient::class)->createOrder([
        'merchant_trade_no' => 'TEST-003',
        'total_fee'         => 149,
        'currency'          => 'USDT',
        'product_name'      => 'Reina POS',
    ]);

    expect($result['prepay_id'])->toBe('BIN-PREPAY-XYZ');
    expect($result['checkout_url'])->toBe('https://pay.binance.com/checkout/BIN-PREPAY-XYZ');
    expect($result['expire_time'])->toBe(1700000000000);
});

it('lanza RuntimeException cuando Binance devuelve error', function () {
    config(['reina.payments.live' => true]);
    config([
        'reina.gateways.binance.api_key' => 'fake-key',
        'reina.gateways.binance.api_secret' => 'fake-secret',
        'reina.gateways.binance.merchant_id' => '12345',
    ]);

    Http::fake([
        'bpay-webapi.binance.com/*' => Http::response([
            'status' => 'FAIL',
            'code'   => '400002',
            'errorMessage' => 'invalid params',
        ], 400),
    ]);

    expect(fn () => app(BinancePayClient::class)->createOrder([
        'merchant_trade_no' => 'TEST-004',
        'total_fee'         => 149,
        'currency'          => 'USDT',
        'product_name'      => 'Reina POS',
    ]))->toThrow(RuntimeException::class, 'rechazó la orden');
});

it('verifica firma HMAC-SHA512 de webhook', function () {
    config(['reina.gateways.binance.api_secret' => 'secret-fijo']);

    $client = app(BinancePayClient::class);

    $timestamp = '1700000000000';
    $nonce     = 'abc123';
    $body      = '{"bizStatus":"PAY_CLOSED"}';

    // Firma esperada calculada con el algoritmo de Binance Pay.
    $expected = hash_hmac('sha512', $timestamp . "\n" . $nonce . "\n" . $body . "\n", 'secret-fijo');

    expect($client->verifyWebhookSignature($timestamp, $nonce, $body, $expected))->toBeTrue();
    expect($client->verifyWebhookSignature($timestamp, $nonce, $body, 'firma-invalida'))->toBeFalse();
});