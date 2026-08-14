<?php

declare(strict_types=1);

use App\Actions\Payments\CreateOrderAction;
use App\Domain\Exceptions\OrderException;
use App\Models\Plan;
use App\Models\User;

beforeEach(function () {
    Plan::updateOrCreate(['code' => 'trial'],   ['name' => 'Prueba 30 días', 'price_cents' => 0,     'currency' => 'USD', 'duration_days' => 30,  'active' => true]);
    Plan::updateOrCreate(['code' => 'lifetime'], ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]);
});

it('crea una Order pending para un plan válido', function () {
    $user = User::factory()->create();
    $order = app(CreateOrderAction::class)->execute($user, 'lifetime');

    expect($order->status)->toBe('pending');
    expect($order->amount_cents)->toBe(14900);
    expect($order->currency)->toBe('USD');
    expect($order->plan_id)->toBe(Plan::where('code', 'lifetime')->value('id'));
});

it('lanza OrderException cuando el plan no existe', function () {
    $user = User::factory()->create();

    expect(fn () => app(CreateOrderAction::class)->execute($user, 'inexistente'))
        ->toThrow(OrderException::class, 'no existe');
});

it('lanza OrderException cuando el plan está inactivo', function () {
    $user = User::factory()->create();
    Plan::create(['code' => 'archived', 'name' => 'X', 'price_cents' => 100, 'currency' => 'USD', 'duration_days' => 30, 'active' => false]);

    expect(fn () => app(CreateOrderAction::class)->execute($user, 'archived'))
        ->toThrow(OrderException::class);
});

it('lanza OrderException cuando el plan es gratis (amount <= 0)', function () {
    $user = User::factory()->create();

    expect(fn () => app(CreateOrderAction::class)->execute($user, 'trial'))
        ->toThrow(OrderException::class, 'monto');
});

it('es idempotente: misma key + mismo usuario = misma Order', function () {
    $user = User::factory()->create();
    $action = app(CreateOrderAction::class);

    $first  = $action->execute($user, 'lifetime', 'idem-key-001');
    $second = $action->execute($user, 'lifetime', 'idem-key-001');

    expect($second->id)->toBe($first->id);
    expect(\App\Models\Order::count())->toBe(1);
});

it('NO es idempotente entre usuarios distintos con la misma key', function () {
    $a = User::factory()->create();
    $b = User::factory()->create();
    $action = app(CreateOrderAction::class);

    $aOrder = $action->execute($a, 'lifetime', 'shared-key');
    $bOrder = $action->execute($b, 'lifetime', 'shared-key');

    expect($bOrder->id)->not->toBe($aOrder->id);
    expect(\App\Models\Order::count())->toBe(2);
});