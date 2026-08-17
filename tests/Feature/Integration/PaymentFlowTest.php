<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Models\License;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Notifications\PaymentApprovedNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    Plan::updateOrCreate(
        ['code' => 'trial'],
        ['name' => 'Prueba 30 días', 'price_cents' => 0, 'currency' => 'USD', 'duration_days' => 30, 'active' => true]
    );
    Plan::updateOrCreate(
        ['code' => 'lifetime'],
        ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]
    );
    config([
        'reina.license.secret' => 'test-secret-32-chars-minimum-xxxxxxx',
        'reina.payments.live' => false,
        'reina.gateways.stripe.webhook_secret' => 'whsec_test_super_secret',
    ]);
});

function signStripePayload(string $payload, int $timestamp = null): string
{
    $timestamp = $timestamp ?? time();
    $signed = $timestamp . '.' . $payload;
    $sig = hash_hmac('sha256', $signed, config('reina.gateways.stripe.webhook_secret'));
    return "t=$timestamp,v1=$sig";
}

/**
 * Flujo E2E completo:
 *   register → trial_key emitida → usuario compra lifetime → webhook Stripe →
 *   payment paid → order paid → license lifetime (revocando trial) → email enviado.
 */
it('flujo E2E: register → compra → webhook → license lifetime + auditoría + email', function () {
    // 1) Registro y emisión de trial.
    $register = $this->postJson('/api/auth/register', [
        'name'     => 'Ana López',
        'email'    => 'ana-flow@example.com',
        'password' => 'secret123',
    ]);
    $register->assertCreated();
    $token = $register->json('data.token');
    $trialKey = $register->json('data.license.key');
    $this->assertNotEmpty($trialKey);

    // 2) Crear orden lifetime (autenticado).
    $orderRes = $this->withToken($token)->postJson('/api/orders', [
        'plan_code' => 'lifetime',
    ], ['Idempotency-Key' => 'e2e-flow-001']);
    $orderRes->assertCreated();
    $orderId = $orderRes->json('data.id');

    // 3) Iniciar checkout de Stripe (mock mode → devuelve session_id).
    $checkoutRes = $this->withToken($token)
        ->postJson('/api/payments/stripe', ['order_id' => $orderId]);
    $checkoutRes->assertOk();
    $sessionId = $checkoutRes->json('data.session_id');

    // 4) Webhook de Stripe con checkout.session.completed (firma válida).
    $payload = json_encode([
        'id'   => 'evt_e2e_flow_001',
        'type' => 'checkout.session.completed',
        'data' => ['object' => [
            'id'                  => $sessionId,
            'client_reference_id' => (string) $orderId,
            'payment_intent'      => 'pi_e2e_123',
        ]],
    ]);
    $sig = signStripePayload($payload);

    $this->call('POST', '/api/webhooks/stripe', [], [], [],
        ['HTTP_STRIPE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'],
        $payload
    )->assertOk();

    // 5) Verificaciones finales.
    $payment = Payment::where('order_id', $orderId)->where('gateway', 'stripe')->first();
    expect($payment->status)->toBe('paid');

    $order = Order::find($orderId);
    expect($order->status)->toBe('paid');
    expect($order->paid_at)->not->toBeNull();

    $user = User::where('email', 'ana-flow@example.com')->first();
    $lifetime = License::where('user_id', $user->id)->where('status', License::STATUS_LIFETIME)->first();
    expect($lifetime)->not->toBeNull();
    expect($lifetime->expires_at)->toBeNull();
    expect($lifetime->key)->not->toBe($trialKey);

    // Trial revocada.
    $trialAfter = License::where('user_id', $user->id)->where('status', License::STATUS_REVOKED)->first();
    expect($trialAfter)->not->toBeNull();
    expect($trialAfter->revoked_reason)->toBe('upgraded_to_lifetime');

    // Audit + Transaction + Email.
    expect(AuditLog::where('action', 'license.issued.lifetime')->where('target_id', $lifetime->id)->exists())->toBeTrue();
    expect(AuditLog::where('action', 'payment.approved.stripe')->where('target_id', $payment->id)->exists())->toBeTrue();
    expect(\App\Models\Transaction::where('payment_id', $payment->id)->exists())->toBeTrue();
    Notification::assertSentTo($user, PaymentApprovedNotification::class);
});

/**
 * Webhook Stripe NO reprocesa y NO envía email duplicado.
 */
it('webhook Stripe duplicado no reprocesa ni envía email doble', function () {
    $user = User::factory()->create();
    $order = Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900,
        'currency' => 'USD',
        'status' => 'pending',
    ]);
    Payment::create([
        'order_id' => $order->id,
        'gateway' => 'stripe',
        'status' => 'pending',
        'amount_cents' => 14900,
        'currency' => 'USD',
        'gateway_payload' => ['session_id' => 'cs_dup_test'],
    ]);

    $payload = json_encode([
        'id'   => 'evt_dup_001',
        'type' => 'checkout.session.completed',
        'data' => ['object' => [
            'id'                  => 'cs_dup_test',
            'client_reference_id' => (string) $order->id,
            'payment_intent'      => 'pi_dup_123',
        ]],
    ]);
    $sig = signStripePayload($payload);

    // Primer request
    $this->call('POST', '/api/webhooks/stripe', [], [], [],
        ['HTTP_STRIPE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $payload
    )->assertOk();

    // Segundo request (mismo event.id)
    $this->call('POST', '/api/webhooks/stripe', [], [], [],
        ['HTTP_STRIPE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $payload
    )->assertOk()->assertJsonPath('message', 'Evento duplicado, ignorado.');

    // Sólo un email enviado.
    Notification::assertSentToTimes($user, PaymentApprovedNotification::class, 1);
});