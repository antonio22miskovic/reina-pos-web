<?php

declare(strict_types=1);

use App\Actions\Payments\ApproveManualPaymentAction;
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
    config(['reina.license.secret' => 'test-secret-32-chars-minimum-xxxxxxx']);
});

function makeManualPaymentScenario(string $gateway = 'pago_movil', string $paymentStatus = 'pending_review'): array
{
    $user = User::factory()->create();
    $admin = User::factory()->create();
    $order = Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900,
        'currency' => 'USD',
        'status' => 'pending',
    ]);
    $payment = Payment::create([
        'order_id' => $order->id,
        'gateway'  => $gateway,
        'status'   => $paymentStatus,
        'reference'=> 'REF-' . strtoupper($gateway) . '-001',
        'amount_cents' => 14900,
        'currency' => 'USD',
        'sender_email' => $gateway === 'zelle' ? 'cliente@example.com' : null,
        'sender_phone' => $gateway === 'pago_movil' ? '+584141234567' : null,
    ]);
    return compact('user', 'admin', 'order', 'payment');
}

it('happy path: aprueba pago manual y emite lifetime', function () {
    ['user' => $user, 'admin' => $admin, 'order' => $order, 'payment' => $payment] = makeManualPaymentScenario();

    $result = app(ApproveManualPaymentAction::class)->execute($payment, $admin, 'Comprobante verificado contra banco');

    expect($result['already_processed'])->toBeFalse();
    expect($result['license']->status)->toBe(License::STATUS_LIFETIME);
    expect($result['license']->user_id)->toBe($user->id);

    $payment->refresh();
    $order->refresh();
    expect($payment->status)->toBe(Payment::STATUS_PAID);
    expect($payment->reviewed_by)->toBe($admin->id);
    expect($payment->review_note)->toBe('Comprobante verificado contra banco');
    expect($order->status)->toBe(Order::STATUS_PAID);

    Notification::assertSentTo($user, PaymentApprovedNotification::class);
    expect(\App\Models\Transaction::where('payment_id', $payment->id)->exists())->toBeTrue();
    expect(AuditLog::where('action', 'payment.approved.manual.pago_movil')->where('target_id', $payment->id)->exists())->toBeTrue();
});

it('idempotente: si el pago ya está paid, no reprocesa', function () {
    ['user' => $user, 'admin' => $admin, 'order' => $order, 'payment' => $payment] = makeManualPaymentScenario('pago_movil', 'paid');

    $result = app(ApproveManualPaymentAction::class)->execute($payment, $admin);

    expect($result['already_processed'])->toBeTrue();
});

it('rechaza gateways automáticos (stripe/binance)', function () {
    $admin = User::factory()->create();
    $user = User::factory()->create();
    $order = Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900, 'currency' => 'USD', 'status' => 'pending',
    ]);
    $payment = Payment::create([
        'order_id' => $order->id, 'gateway' => 'stripe', 'status' => 'pending',
        'amount_cents' => 14900, 'currency' => 'USD',
        'gateway_payload' => ['session_id' => 'cs_x'],
    ]);

    expect(fn () => app(ApproveManualPaymentAction::class)->execute($payment, $admin))
        ->toThrow(InvalidArgumentException::class);
});

it('rechaza pagos que no están en pending_review', function () {
    ['admin' => $admin, 'payment' => $payment] = makeManualPaymentScenario('pago_movil', 'expired');

    expect(fn () => app(ApproveManualPaymentAction::class)->execute($payment, $admin))
        ->toThrow(InvalidArgumentException::class, 'pending_review');
});

it('revoca trial previa y emite lifetime en una sola operación', function () {
    ['user' => $user, 'admin' => $admin, 'order' => $order, 'payment' => $payment] = makeManualPaymentScenario();
    // El usuario ya tiene un trial del flujo de registro.
    app(\App\Actions\Licensing\IssueTrialLicenseAction::class)->execute($user);

    app(ApproveManualPaymentAction::class)->execute($payment, $admin);

    $trial = License::where('user_id', $user->id)
        ->where('status', License::STATUS_REVOKED)
        ->where('revoked_reason', 'upgraded_to_lifetime')
        ->first();
    expect($trial)->not->toBeNull();
});