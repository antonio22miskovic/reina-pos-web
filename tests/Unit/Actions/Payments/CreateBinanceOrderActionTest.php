<?php

declare(strict_types=1);

use App\Actions\Payments\CreateBinanceOrderAction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;

beforeEach(function () {
    Plan::updateOrCreate(['code' => 'lifetime'], ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]);
    config(['reina.payments.live' => false]);
});

function makeBinanceOrder(): Order
{
    $user = User::factory()->create();
    return Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900,
        'currency' => 'USD',
        'status' => 'pending',
    ]);
}

it('modo dev: devuelve checkout_url mockeada del BinancePayClient', function () {
    $order = makeBinanceOrder();

    $result = app(CreateBinanceOrderAction::class)->execute(
        $order,
        'https://app.reina-pos.com/gracias',
        'https://app.reina-pos.com/billing/upgrade',
    );

    expect($result['checkout_url'])->toContain('https://pay.binance.com/checkout/mock/');
    expect($result['prepay_id'])->toStartWith('MOCK-BINANCE-');

    $payment = Payment::where('order_id', $order->id)->where('gateway', 'binance')->first();
    expect($payment)->not->toBeNull();
    expect($payment->status)->toBe(Payment::STATUS_PENDING);
    expect($payment->gateway_payload['prepay_id'])->toBe($result['prepay_id']);
    expect($payment->gateway_payload['checkout_url'])->toBe($result['checkout_url']);
    expect($payment->gateway_payload)->toHaveKey('binance_order_id');
    expect($payment->gateway_payload)->toHaveKey('merchant_trade_no');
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

    expect(fn () => app(CreateBinanceOrderAction::class)->execute($order, 'x', 'y'))
        ->toThrow(\App\Domain\Exceptions\OrderException::class);
});

it('es idempotente: una segunda llamada devuelve el mismo Payment', function () {
    $order = makeBinanceOrder();

    $first  = app(CreateBinanceOrderAction::class)->execute($order, 'x', 'y');
    $second = app(CreateBinanceOrderAction::class)->execute($order, 'x', 'y');

    expect($second['payment']->id)->toBe($first['payment']->id);
    expect(Payment::where('order_id', $order->id)->where('gateway', 'binance')->count())->toBe(1);
});

it('usa merchant_trade_no único por orden', function () {
    $order = makeBinanceOrder();

    app(CreateBinanceOrderAction::class)->execute($order, 'x', 'y');

    $payment = Payment::where('order_id', $order->id)->where('gateway', 'binance')->first();
    expect($payment->gateway_payload['merchant_trade_no'])->toStartWith('reina-order-');
});