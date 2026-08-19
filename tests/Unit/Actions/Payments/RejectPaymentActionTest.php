<?php

declare(strict_types=1);

use App\Actions\Payments\RejectPaymentAction;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Notifications\PaymentRejectedNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    Plan::updateOrCreate(
        ['code' => 'lifetime'],
        ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]
    );
});

function makePaymentPendingReview(): array
{
    $user = User::factory()->create();
    $admin = User::factory()->create();
    $order = Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900, 'currency' => 'USD', 'status' => 'pending',
    ]);
    $payment = Payment::create([
        'order_id' => $order->id,
        'gateway'  => 'pago_movil',
        'status'   => 'pending_review',
        'reference'=> 'REF-999',
        'amount_cents' => 14900, 'currency' => 'USD',
        'sender_phone' => '+584141234567',
    ]);
    return compact('user', 'admin', 'order', 'payment');
}

it('happy path: rechaza pago y registra actor + email', function () {
    ['user' => $user, 'admin' => $admin, 'order' => $order, 'payment' => $payment] = makePaymentPendingReview();

    $result = app(RejectPaymentAction::class)->execute($payment, $admin, 'Comprobante ilegible');

    $payment->refresh();
    $order->refresh();
    expect($payment->status)->toBe(Payment::STATUS_REJECTED);
    expect($payment->reviewed_by)->toBe($admin->id);
    expect($payment->review_note)->toBe('Comprobante ilegible');
    expect($order->status)->toBe(Order::STATUS_REJECTED);

    Notification::assertSentTo($user, PaymentRejectedNotification::class);

    $log = AuditLog::where('action', 'payment.rejected.manual.pago_movil')->first();
    expect($log)->not->toBeNull();
    expect($log->actor_id)->toBe($admin->id);

    // Fase 8: tracking server-side payment_rejected.
    expect(\App\Models\TrackingEvent::where('event_name', 'payment_rejected')
        ->where('user_id', $user->id)->exists())->toBeTrue();
});

it('rechaza gateways automáticos', function () {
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

    expect(fn () => app(RejectPaymentAction::class)->execute($payment, $admin, 'motivo'))
        ->toThrow(InvalidArgumentException::class);
});

it('rechaza pagos que no están en pending_review', function () {
    ['admin' => $admin, 'payment' => $payment] = makePaymentPendingReview();
    $payment->update(['status' => 'paid']);

    expect(fn () => app(RejectPaymentAction::class)->execute($payment, $admin, 'motivo válido'))
        ->toThrow(InvalidArgumentException::class, 'pending_review');
});

it('valida que la nota tenga al menos 5 caracteres', function () {
    ['admin' => $admin, 'payment' => $payment] = makePaymentPendingReview();

    expect(fn () => app(RejectPaymentAction::class)->execute($payment, $admin, 'abc'))
        ->toThrow(InvalidArgumentException::class, '5 caracteres');
});

it('valida que la nota no sea sólo espacios', function () {
    ['admin' => $admin, 'payment' => $payment] = makePaymentPendingReview();

    expect(fn () => app(RejectPaymentAction::class)->execute($payment, $admin, '     '))
        ->toThrow(InvalidArgumentException::class);
});