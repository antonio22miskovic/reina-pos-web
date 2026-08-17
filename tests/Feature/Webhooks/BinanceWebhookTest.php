<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;

beforeEach(function () {
    config([
        'reina.gateways.binance.api_key'    => 'test-binance-key',
        'reina.gateways.binance.api_secret' => 'test-binance-secret',
        'reina.license.secret' => 'test-secret-32-chars-minimum-xxxxxxx',
        'reina.payments.live' => false,
    ]);
    Plan::updateOrCreate(
        ['code' => 'lifetime'],
        ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]
    );
});

function makeBinancePayment(): Payment
{
    $user = User::factory()->create();
    $order = Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900,
        'currency' => 'USD',
        'status' => 'pending',
    ]);
    return Payment::create([
        'order_id' => $order->id,
        'gateway' => 'binance',
        'status' => 'pending',
        'amount_cents' => 14900,
        'currency' => 'USD',
        'gateway_payload' => ['prepay_id' => 'binance_prepay_xyz'],
    ]);
}

function signBinancePayload(string $payload, int $timestampMs = null, string $nonce = null): array
{
    $timestampMs = $timestampMs ?? (int) (microtime(true) * 1000);
    $nonce = $nonce ?? bin2hex(random_bytes(16));
    $secret = config('reina.gateways.binance.api_secret');
    $signedPayload = $timestampMs . "\n" . $nonce . "\n" . $payload . "\n";
    $signature = hash_hmac('sha512', $signedPayload, $secret);
    return [$timestampMs, $nonce, $signature];
}

/**
 * Test 1: PAY_SUCCESS con HMAC válido + timestamp fresco.
 */
it('procesa PAY_SUCCESS con HMAC válido → emite lifetime', function () {
    $payment = makeBinancePayment();
    $payload = json_encode([
        'bizId'      => 'BIZ_TEST_001',
        'bizStatus'  => 'PAY_SUCCESS',
        'data'       => [
            'prepayId'        => 'binance_prepay_xyz',
            'merchantTradeNo' => 'reina-order-' . $payment->order_id . '-abc12345',
            'transactionId'   => 'binance_tx_12345',
        ],
    ]);
    [$ts, $nonce, $sig] = signBinancePayload($payload);

    $this->call(
        'POST',
        '/api/webhooks/binance',
        [], [], [],
        [
            'HTTP_BINANCEPAY_TIMESTAMP'            => (string) $ts,
            'HTTP_BINANCEPAY_NONCE'                => $nonce,
            'HTTP_BINANCEPAY_CERTIFICATE_SIGNATURE'=> $sig,
            'CONTENT_TYPE'                         => 'application/json',
        ],
        $payload
    )->assertOk()
      ->assertJsonPath('success', true);

    $payment->refresh();
    expect($payment->status)->toBe('paid');
});

it('rechaza webhook de Binance con HMAC inválido', function () {
    $payload = json_encode(['bizId' => 'BIZ_TEST_002', 'bizStatus' => 'PAY_SUCCESS']);
    $badSig = 'binance_invalid_signature';

    $response = $this->withoutExceptionHandling()
        ->call(
            'POST',
            '/api/webhooks/binance',
            [], [], [],
            [
                'HTTP_BINANCEPAY_TIMESTAMP'             => (string) (time() * 1000),
                'HTTP_BINANCEPAY_NONCE'                 => bin2hex(random_bytes(16)),
                'HTTP_BINANCEPAY_CERTIFICATE_SIGNATURE' => $badSig,
                'CONTENT_TYPE'                          => 'application/json',
            ],
            $payload
        );
    expect($response->getStatusCode())->toBe(401);
});

/**
 * Test 3: timestamp viejo (>5 min) → 401.
 */
it('rechaza webhook de Binance con timestamp fuera de la ventana', function () {
    $payload = json_encode(['bizId' => 'BIZ_TEST_003', 'bizStatus' => 'PAY_SUCCESS']);
    [$ts, $nonce, $sig] = signBinancePayload($payload, (int) ((time() - 600) * 1000)); // -10 min

    $this->call(
        'POST',
        '/api/webhooks/binance',
        [], [], [],
        [
            'HTTP_BINANCEPAY_TIMESTAMP'             => (string) $ts,
            'HTTP_BINANCEPAY_NONCE'                 => $nonce,
            'HTTP_BINANCEPAY_CERTIFICATE_SIGNATURE' => $sig,
            'CONTENT_TYPE'                          => 'application/json',
        ],
        $payload
    )->assertStatus(401);
});

/**
 * Test 4: PAY_SUCCESS idempotente.
 */
it('es idempotente: PAY_SUCCESS duplicado se ignora sin reprocesar', function () {
    $payment = makeBinancePayment();
    $payload = json_encode([
        'bizId'     => 'BIZ_TEST_DUP',
        'bizStatus' => 'PAY_SUCCESS',
        'data'      => ['prepayId' => 'binance_prepay_xyz'],
    ]);
    [$ts, $nonce, $sig] = signBinancePayload($payload);

    $this->call('POST', '/api/webhooks/binance', [], [], [],
        [
            'HTTP_BINANCEPAY_TIMESTAMP'             => (string) $ts,
            'HTTP_BINANCEPAY_NONCE'                 => $nonce,
            'HTTP_BINANCEPAY_CERTIFICATE_SIGNATURE' => $sig,
            'CONTENT_TYPE'                          => 'application/json',
        ], $payload
    )->assertOk();

    $payment->refresh();
    expect($payment->status)->toBe('paid');

    // Replay
    $this->call('POST', '/api/webhooks/binance', [], [], [],
        [
            'HTTP_BINANCEPAY_TIMESTAMP'             => (string) $ts,
            'HTTP_BINANCEPAY_NONCE'                 => $nonce,
            'HTTP_BINANCEPAY_CERTIFICATE_SIGNATURE' => $sig,
            'CONTENT_TYPE'                          => 'application/json',
        ], $payload
    )->assertOk()->assertJsonPath('message', 'Evento duplicado, ignorado.');
});