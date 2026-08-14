<?php

declare(strict_types=1);

use App\Actions\Payments\CreateStripeCheckoutAction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;

beforeEach(function () {
    Plan::updateOrCreate(['code' => 'lifetime'], ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]);
    config(['reina.payments.live' => false]);
});

function makeStripeOrder(?User $user = null): Order
{
    $user ??= User::factory()->create();
    return Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900,
        'currency' => 'USD',
        'status' => 'pending',
    ]);
}

it('modo dev: devuelve checkout_url mockeada sin llamar a Stripe', function () {
    $order = makeStripeOrder();

    $result = app(CreateStripeCheckoutAction::class)->execute(
        $order,
        'https://app.reina-pos.com/gracias',
        'https://app.reina-pos.com/billing/upgrade',
    );

    expect($result['checkout_url'])->toContain('https://checkout.stripe.com/c/pay/cs_test_mock_');
    expect($result['session_id'])->toStartWith('cs_test_mock_');

    $payment = Payment::where('order_id', $order->id)->where('gateway', 'stripe')->first();
    expect($payment)->not->toBeNull();
    expect($payment->status)->toBe(Payment::STATUS_PENDING);
    expect($payment->gateway_payload)->toHaveKey('mock');
    expect($payment->gateway_payload)->toHaveKey('session_id');
    expect($payment->gateway_payload)->toHaveKey('payment_intent');
});

it('modo live: falla si falta STRIPE_SECRET_KEY', function () {
    config(['reina.payments.live' => true]);
    config(['reina.gateways.stripe.secret_key' => '']);

    $order = makeStripeOrder();

    expect(fn () => app(CreateStripeCheckoutAction::class)->execute($order, 'x', 'y'))
        ->toThrow(RuntimeException::class, 'STRIPE_SECRET_KEY');
});

it('persiste el session_id y payment_intent en gateway_payload', function () {
    $order = makeStripeOrder();

    $result = app(CreateStripeCheckoutAction::class)->execute($order, 'x', 'y');

    $payment = Payment::where('order_id', $order->id)->where('gateway', 'stripe')->first();
    expect($payment->gateway_payload['session_id'])->toBe($result['session_id']);
    expect($payment->gateway_payload)->toHaveKey('payment_intent');
});

it('es idempotente: una segunda llamada devuelve el mismo Payment', function () {
    $order = makeStripeOrder();

    $first  = app(CreateStripeCheckoutAction::class)->execute($order, 'x', 'y');
    $second = app(CreateStripeCheckoutAction::class)->execute($order, 'x', 'y');

    expect($second['payment']->id)->toBe($first['payment']->id);
    expect(Payment::where('order_id', $order->id)->where('gateway', 'stripe')->count())->toBe(1);
});

it('rechaza Order con amount <= 0', function () {
    $user = User::factory()->create();
    $order = Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 0,
        'currency' => 'USD',
        'status' => 'pending',
    ]);

    expect(fn () => app(CreateStripeCheckoutAction::class)->execute($order, 'x', 'y'))
        ->toThrow(\App\Domain\Exceptions\OrderException::class);
});