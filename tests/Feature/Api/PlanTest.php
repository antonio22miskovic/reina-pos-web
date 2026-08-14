<?php

declare(strict_types=1);

use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Plan::updateOrCreate(['code' => 'trial'],   ['name' => 'Prueba 30 días', 'price_cents' => 0,     'currency' => 'USD', 'duration_days' => 30,  'active' => true]);
    Plan::updateOrCreate(['code' => 'lifetime'], ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]);
    Plan::updateOrCreate(['code' => 'enterprise'], ['name' => 'Enterprise', 'price_cents' => 99900, 'currency' => 'USD', 'duration_days' => null, 'active' => false]);
});

it('GET /api/plans devuelve solo los planes activos', function () {
    $response = $this->getJson('/api/plans');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.code', 'trial')      // precio 0 primero
        ->assertJsonPath('data.1.code', 'lifetime')   // después
        ->assertJsonPath('data.1.is_lifetime', true);
});

it('GET /api/plans/{code} devuelve un plan específico', function () {
    $this->getJson('/api/plans/lifetime')
        ->assertOk()
        ->assertJsonPath('data.code', 'lifetime')
        ->assertJsonPath('data.price_cents', 14900);
});

it('GET /api/plans/{code} devuelve 404 si el plan no existe', function () {
    $this->getJson('/api/plans/inexistente')
        ->assertStatus(404)
        ->assertJsonPath('success', false);
});

it('GET /api/plans/{code} devuelve 404 si el plan está inactivo', function () {
    $this->getJson('/api/plans/enterprise')
        ->assertStatus(404);
});