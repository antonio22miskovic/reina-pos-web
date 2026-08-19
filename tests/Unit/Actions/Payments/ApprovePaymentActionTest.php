<?php

declare(strict_types=1);

use App\Actions\Licensing\IssueLifetimeLicenseAction;
use App\Actions\Payments\ApprovePaymentAction;
use App\Actions\Payments\CreateStripeCheckoutAction;
use App\Models\AuditLog;
use App\Models\License;
use App\Models\Notification as NotificationModel;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\OnboardingD0Notification;
use App\Notifications\PaymentApprovedNotification;
use App\Models\OnboardingProgress;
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
    config(['reina.payments.live' => false]);
});

function makeApprovedScenario(string $gateway = 'stripe'): array
{
    $user = User::factory()->create();
    $order = Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900,
        'currency' => 'USD',
        'status' => 'pending',
    ]);
    $payment = Payment::create([
        'order_id' => $order->id,
        'gateway' => $gateway,
        'status' => 'pending',
        'amount_cents' => 14900,
        'currency' => 'USD',
        'gateway_payload' => ['session_id' => 'cs_test_123', 'prepay_id' => 'mock'],
    ]);
    return compact('user', 'order', 'payment');
}

it('happy path: marca payment paid, order paid, emite lifetime y notifica', function () {
    ['user' => $user, 'order' => $order, 'payment' => $payment] = makeApprovedScenario();

    $result = app(ApprovePaymentAction::class)->execute($payment);

    expect($result['already_processed'])->toBeFalse();

    $payment->refresh();
    $order->refresh();
    expect($payment->status)->toBe(Payment::STATUS_PAID);
    expect($order->status)->toBe(Order::STATUS_PAID);
    expect($order->paid_at)->not->toBeNull();

    expect($result['license'])->toBeInstanceOf(License::class);
    expect($result['license']->status)->toBe(License::STATUS_LIFETIME);
    expect($result['license']->user_id)->toBe($user->id);

    // Email enviado
    Notification::assertSentTo($user, PaymentApprovedNotification::class);

    // Transacción contable registrada
    expect(Transaction::where('payment_id', $payment->id)->count())->toBe(1);

    // Audit log
    $log = AuditLog::where('action', 'payment.approved.stripe')->first();
    expect($log)->not->toBeNull();
    expect($log->target_id)->toBe($payment->id);

    // Fase 7: hook D+0 de onboarding.
    Notification::assertSentTo($user, OnboardingD0Notification::class);
    $progress = OnboardingProgress::where('user_id', $user->id)
        ->where('license_id', $result['license']->id)
        ->first();
    expect($progress)->not->toBeNull();
    expect($progress->d0_sent_at)->not->toBeNull();
    expect($progress->d3_sent_at)->toBeNull();
    expect($progress->d7_sent_at)->toBeNull();

    // Fase 8: tracking server-side payment_succeeded.
    expect(\App\Models\TrackingEvent::where('event_name', 'payment_succeeded')
        ->where('user_id', $user->id)->exists())->toBeTrue();
});

it('idempotente: si el pago ya está paid, no reprocesa', function () {
    ['user' => $user, 'order' => $order, 'payment' => $payment] = makeApprovedScenario();
    app(ApprovePaymentAction::class)->execute($payment);

    $countLicensesBefore = \App\Models\License::where('user_id', $user->id)->count();

    $result = app(ApprovePaymentAction::class)->execute($payment);

    expect($result['already_processed'])->toBeTrue();
    expect(\App\Models\License::where('user_id', $user->id)->count())->toBe($countLicensesBefore);
});

it('revoca trial previa cuando aprueba el lifetime', function () {
    ['user' => $user, 'order' => $order, 'payment' => $payment] = makeApprovedScenario();
    app(\App\Actions\Licensing\IssueTrialLicenseAction::class)->execute($user);

    app(ApprovePaymentAction::class)->execute($payment);

    $trial = \App\Models\License::where('user_id', $user->id)
        ->where('status', License::STATUS_REVOKED)
        ->where('revoked_reason', 'upgraded_to_lifetime')
        ->first();
    expect($trial)->not->toBeNull();
});

it('rechaza gateways manuales (pago_movil / zelle)', function () {
    ['user' => $user, 'order' => $order, 'payment' => $payment] = makeApprovedScenario('pago_movil');

    expect(fn () => app(ApprovePaymentAction::class)->execute($payment))
        ->toThrow(InvalidArgumentException::class, 'sólo aplica a pagos automáticos');
});