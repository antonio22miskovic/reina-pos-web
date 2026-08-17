<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;

beforeEach(function () {
    config([
        'reina.license.secret' => 'test-secret-32-chars-minimum-xxxxxxx',
        'reina.payments.live' => false,
        'reina.gateways.stripe.webhook_secret' => 'whsec_test_super_secret',
    ]);
    Plan::updateOrCreate(
        ['code' => 'lifetime'],
        ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]
    );
});

function makeStripePayment(): Payment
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
        'gateway' => 'stripe',
        'status' => 'pending',
        'amount_cents' => 14900,
        'currency' => 'USD',
        'gateway_payload' => ['session_id' => 'cs_test_session_xyz'],
    ]);
}

if (!function_exists('signStripePayload')) {
    function signStripePayload(string $payload, int $timestamp = null): string
    {
        $timestamp = $timestamp ?? time();
        $secret = config('reina.gateways.stripe.webhook_secret');
        $signed = $timestamp . '.' . $payload;
        $signature = hash_hmac('sha256', $signed, $secret);
        return "t=$timestamp,v1=$signature";
    }
}

/**
 * Test 1: webhook con firma válida + evento checkout.session.completed.
 */
it('procesa checkout.session.completed con firma válida → emite lifetime', function () {
    $payment = makeStripePayment();
    $payload = json_encode([
        'id'   => 'evt_test_001',
        'type' => 'checkout.session.completed',
        'data' => ['object' => [
            'id'                  => 'cs_test_session_xyz',
            'client_reference_id' => (string) $payment->order_id,
            'payment_intent'      => 'pi_test_123',
            'amount_total'        => 14900,
            'currency'            => 'usd',
        ]],
    ]);
    $sig = signStripePayload($payload);

    $response = $this->call(
        'POST',
        '/api/webhooks/stripe',
        [], [], [],
        ['HTTP_STRIPE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertOk()->assertJsonPath('success', true);
    $payment->refresh();
    expect($payment->status)->toBe('paid');
    expect($payment->order->status)->toBe('paid');
});

/**
 * Test 2: firma inválida → 401.
 */
it('rechaza webhook de Stripe con firma inválida', function () {
    $payload = json_encode(['id' => 'evt_test_002', 'type' => 'checkout.session.completed']);
    $badSig = 't=' . time() . ',v1=invalid_signature_here';

    $this->call(
        'POST',
        '/api/webhooks/stripe',
        [], [], [],
        ['HTTP_STRIPE_SIGNATURE' => $badSig, 'CONTENT_TYPE' => 'application/json'],
        $payload
    )->assertStatus(401)
      ->assertJsonPath('success', false);
});

/**
 * Test 3: evento duplicado → 200 silencioso, no reprocesa.
 */
it('es idempotente: evento duplicado se ignora sin reprocesar', function () {
    $payment = makeStripePayment();
    $payload = json_encode([
        'id'   => 'evt_test_003',
        'type' => 'checkout.session.completed',
        'data' => ['object' => [
            'id'                  => 'cs_test_session_xyz',
            'client_reference_id' => (string) $payment->order_id,
            'payment_intent'      => 'pi_123',
        ]],
    ]);
    $sig = signStripePayload($payload);

    // Primer request → procesa
    $this->call('POST', '/api/webhooks/stripe', [], [], [],
        ['HTTP_STRIPE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'],
        $payload
    )->assertOk();

    $payment->refresh();
    expect($payment->status)->toBe('paid');

    // Segundo request (mismo event.id) → ignorado
    $this->call('POST', '/api/webhooks/stripe', [], [], [],
        ['HTTP_STRIPE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'],
        $payload
    )->assertOk()
      ->assertJsonPath('message', 'Evento duplicado, ignorado.');
});

/**
 * Test 4: tipo de evento no soportado → 200 ignorado.
 */
it('ignora tipos de evento no soportados', function () {
    $payload = json_encode(['id' => 'evt_test_004', 'type' => 'customer.subscription.updated']);
    $sig = signStripePayload($payload);

    $this->call('POST', '/api/webhooks/stripe', [], [], [],
        ['HTTP_STRIPE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'],
        $payload
    )->assertOk()
      ->assertSee('ignorad');
});