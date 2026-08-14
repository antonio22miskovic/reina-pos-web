<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\Plan;
use App\Models\User;

beforeEach(function () {
    Plan::updateOrCreate(['code' => 'lifetime'], ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]);
    config(['reina.payments.live' => false]);
});

function makeOrderFor(?User $user = null): Order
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

it('POST /api/payments/stripe devuelve checkout_url mockeada', function () {
    $user = User::factory()->create();
    $order = makeOrderFor($user);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/payments/stripe', ['order_id' => $order->id])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.checkout_url', fn ($url) => str_starts_with($url, 'https://checkout.stripe.com/c/pay/cs_test_mock_'));
});

it('POST /api/payments/binance devuelve checkout_url mockeada', function () {
    $user = User::factory()->create();
    $order = makeOrderFor($user);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/payments/binance', ['order_id' => $order->id])
        ->assertOk()
        ->assertJsonPath('data.checkout_url', fn ($url) => str_contains($url, 'https://pay.binance.com/checkout/mock/'));
});

it('POST /api/payments/manual con Pago Móvil crea payment pending_review', function () {
    $user = User::factory()->create();
    $order = makeOrderFor($user);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/payments/manual', [
            'order_id'     => $order->id,
            'gateway'      => 'pago_movil',
            'reference'    => 'REF-001',
            'sender_phone' => '+584141234567',
            'amount_cents' => 14900,
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending_review');
});

it('POST /api/payments/manual con Zelle sin email devuelve 422', function () {
    $user = User::factory()->create();
    $order = makeOrderFor($user);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/payments/manual', [
            'order_id'     => $order->id,
            'gateway'      => 'zelle',
            'reference'    => 'Z-001',
            'amount_cents' => 14900,
        ])
        ->assertStatus(422);
});

it('rechaza pago a una orden de otro usuario', function () {
    $a = User::factory()->create();
    $b = User::factory()->create();
    $orderB = makeOrderFor($b);

    $this->actingAs($a, 'sanctum')
        ->postJson('/api/payments/stripe', ['order_id' => $orderB->id])
        ->assertStatus(404);
});

it('rechaza gateway inválido en manual', function () {
    $user = User::factory()->create();
    $order = makeOrderFor($user);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/payments/manual', [
            'order_id'     => $order->id,
            'gateway'      => 'stripe',
            'reference'    => 'X',
            'amount_cents' => 14900,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['gateway']);
});