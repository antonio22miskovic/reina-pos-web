<?php

declare(strict_types=1);

use App\Models\Plan;
use App\Models\User;

beforeEach(function () {
    Plan::updateOrCreate(['code' => 'lifetime'], ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]);
});

it('POST /api/orders crea una orden con Idempotency-Key', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user, 'sanctum')
        ->withHeaders(['Idempotency-Key' => 'key-001'])
        ->postJson('/api/orders', ['plan_code' => 'lifetime']);

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.plan_code', 'lifetime')
        ->assertJsonPath('data.amount_cents', 14900);
});

it('rechaza POST /api/orders sin Idempotency-Key', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/orders', ['plan_code' => 'lifetime'])
        ->assertStatus(400)
        ->assertJsonPath('success', false);
});

it('rechaza POST /api/orders con plan_code inválido', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->withHeaders(['Idempotency-Key' => 'key-002'])
        ->postJson('/api/orders', ['plan_code' => 'no-existe'])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
});

it('POST /api/orders es idempotente con misma key', function () {
    $user = User::factory()->create();

    $first = $this->actingAs($user, 'sanctum')
        ->withHeaders(['Idempotency-Key' => 'key-retry'])
        ->postJson('/api/orders', ['plan_code' => 'lifetime'])
        ->json('data.id');

    $second = $this->actingAs($user, 'sanctum')
        ->withHeaders(['Idempotency-Key' => 'key-retry'])
        ->postJson('/api/orders', ['plan_code' => 'lifetime'])
        ->json('data.id');

    expect($second)->toBe($first);
    expect(\App\Models\Order::count())->toBe(1);
});

it('POST /api/orders requiere autenticación', function () {
    $this->postJson('/api/orders', ['plan_code' => 'lifetime'])
        ->assertStatus(401);
});

it('GET /api/orders/{id} devuelve la orden del usuario autenticado', function () {
    $user = User::factory()->create();
    $order = \App\Models\Order::create([
        'user_id' => $user->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'amount_cents' => 14900,
        'currency' => 'USD',
        'status' => 'pending',
    ]);

    $this->actingAs($user, 'sanctum')
        ->getJson("/api/orders/{$order->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $order->id);
});