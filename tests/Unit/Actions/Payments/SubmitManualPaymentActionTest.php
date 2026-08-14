<?php

declare(strict_types=1);

use App\Actions\Payments\SubmitManualPaymentAction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;

beforeEach(function () {
    Plan::updateOrCreate(['code' => 'lifetime'], ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]);
    config(['reina.manual_payments.expiration_hours' => 48]);
});

function makeOrder(string $status = 'pending'): Order
{
    $user = User::factory()->create();
    return Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900,
        'currency' => 'USD',
        'status' => $status,
    ]);
}

it('crea pago manual Pago Móvil en pending_review con expiración a 48h', function () {
    $order = makeOrder();

    $payment = app(SubmitManualPaymentAction::class)->execute($order, [
        'gateway'      => 'pago_movil',
        'reference'    => 'REF-123456',
        'sender_phone' => '+584141234567',
        'amount_cents' => 14900,
    ]);

    expect($payment->status)->toBe(Payment::STATUS_PENDING_REVIEW);
    expect($payment->reference)->toBe('REF-123456');
    expect($payment->sender_phone)->toBe('+584141234567');
    expect($payment->amount_cents)->toBe(14900);
    expect($payment->expires_at->diffInHours(now()))->toBeLessThanOrEqual(48);
});

it('crea pago manual Zelle con sender_email obligatorio', function () {
    $order = makeOrder();

    $payment = app(SubmitManualPaymentAction::class)->execute($order, [
        'gateway'      => 'zelle',
        'reference'    => 'Z-9876',
        'sender_email' => 'cliente@example.com',
        'amount_cents' => 14900,
    ]);

    expect($payment->status)->toBe(Payment::STATUS_PENDING_REVIEW);
    expect($payment->sender_email)->toBe('cliente@example.com');
});

it('rechaza Zelle sin sender_email', function () {
    $order = makeOrder();

    expect(fn () => app(SubmitManualPaymentAction::class)->execute($order, [
        'gateway'      => 'zelle',
        'reference'    => 'Z-9876',
        'amount_cents' => 14900,
    ]))->toThrow(InvalidArgumentException::class, 'email del emisor');
});

it('rechaza gateway no manual (stripe)', function () {
    $order = makeOrder();

    expect(fn () => app(SubmitManualPaymentAction::class)->execute($order, [
        'gateway'      => 'stripe',
        'reference'    => 'X',
        'amount_cents' => 14900,
    ]))->toThrow(\App\Domain\Exceptions\OrderException::class);
});

it('rechaza monto que no coincide con la orden', function () {
    $order = makeOrder();

    expect(fn () => app(SubmitManualPaymentAction::class)->execute($order, [
        'gateway'      => 'pago_movil',
        'reference'    => 'REF-001',
        'amount_cents' => 99,
    ]))->toThrow(InvalidArgumentException::class, 'no coincide');
});

it('rechaza Order ya pagada', function () {
    $order = makeOrder(Order::STATUS_PAID);

    expect(fn () => app(SubmitManualPaymentAction::class)->execute($order, [
        'gateway'      => 'pago_movil',
        'reference'    => 'REF-001',
        'amount_cents' => 14900,
    ]))->toThrow(InvalidArgumentException::class);
});

it('rechaza reference vacía', function () {
    $order = makeOrder();

    expect(fn () => app(SubmitManualPaymentAction::class)->execute($order, [
        'gateway'      => 'pago_movil',
        'reference'    => '',
        'amount_cents' => 14900,
    ]))->toThrow(InvalidArgumentException::class, 'referencia');
});

it('permite reintento cuando la Order fue rechazada', function () {
    $order = makeOrder(Order::STATUS_REJECTED);

    $payment = app(SubmitManualPaymentAction::class)->execute($order, [
        'gateway'      => 'pago_movil',
        'reference'    => 'REF-002',
        'amount_cents' => 14900,
    ]);

    expect($payment->status)->toBe(Payment::STATUS_PENDING_REVIEW);
});