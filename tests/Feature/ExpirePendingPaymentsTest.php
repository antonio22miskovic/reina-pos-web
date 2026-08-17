<?php

declare(strict_types=1);

use App\Console\Commands\ExpirePendingPayments;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Plan::updateOrCreate(
        ['code' => 'lifetime'],
        ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]
    );
});

function makeExpiredPaymentCandidate(int $expiresInHours): array
{
    $user = User::factory()->create();
    $order = Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900, 'currency' => 'USD', 'status' => 'pending',
    ]);
    $payment = Payment::create([
        'order_id' => $order->id,
        'gateway'  => 'pago_movil',
        'status'   => 'pending_review',
        'reference'=> 'REF-EXP',
        'amount_cents' => 14900, 'currency' => 'USD',
        'expires_at' => now()->addHours($expiresInHours),
    ]);
    return compact('user', 'order', 'payment');
}

it('marca como expired los pagos pending_review con expires_at en el pasado', function () {
    ['order' => $order, 'payment' => $payment] = makeExpiredPaymentCandidate(-1); // ya expiró

    $this->artisan(ExpirePendingPayments::class)
        ->expectsOutputToContain('Expirados: 1 pagos')
        ->assertExitCode(0);

    $payment->refresh();
    $order->refresh();
    expect($payment->status)->toBe(Payment::STATUS_EXPIRED);
    expect($order->status)->toBe(Order::STATUS_EXPIRED);
});

it('ignora pagos pendientes que aún no expiraron', function () {
    ['payment' => $payment, 'order' => $order] = makeExpiredPaymentCandidate(12);

    $this->artisan(ExpirePendingPayments::class)->assertExitCode(0);

    $payment->refresh();
    expect($payment->status)->toBe(Payment::STATUS_PENDING_REVIEW);
});

it('NO afecta pagos que no están en pending_review', function () {
    $user = User::factory()->create();
    $order = Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900, 'currency' => 'USD', 'status' => 'pending',
    ]);
    $paidPayment = Payment::create([
        'order_id' => $order->id,
        'gateway'  => 'stripe',
        'status'   => 'paid',
        'amount_cents' => 14900, 'currency' => 'USD',
        'expires_at' => now()->subHour(), // ya pasó pero no es pending_review
        'gateway_payload' => ['session_id' => 'cs_x'],
    ]);

    $this->artisan(ExpirePendingPayments::class)->assertExitCode(0);

    $paidPayment->refresh();
    expect($paidPayment->status)->toBe(Payment::STATUS_PAID); // no se toca
});

it('no afecta la orden si hay otro pago pendiente activo', function () {
    $user = User::factory()->create();
    $order = Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900, 'currency' => 'USD', 'status' => 'pending',
    ]);
    // Pago 1: expirado.
    Payment::create([
        'order_id' => $order->id, 'gateway' => 'pago_movil',
        'status'   => 'pending_review', 'amount_cents' => 14900, 'currency' => 'USD',
        'expires_at' => now()->subHour(),
    ]);
    // Pago 2: activo (reintento del usuario con otro método).
    Payment::create([
        'order_id' => $order->id, 'gateway' => 'zelle',
        'status'   => 'pending_review', 'amount_cents' => 14900, 'currency' => 'USD',
        'expires_at' => now()->addHours(40),
    ]);

    $this->artisan(ExpirePendingPayments::class)->assertExitCode(0);

    $order->refresh();
    expect($order->status)->toBe(Order::STATUS_PENDING);
});