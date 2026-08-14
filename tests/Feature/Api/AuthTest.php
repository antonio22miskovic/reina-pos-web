<?php

declare(strict_types=1);

use App\Models\Plan;
use App\Models\User;

beforeEach(function () {
    Plan::updateOrCreate(
        ['code' => 'trial'],
        ['name' => 'Prueba 30 días', 'price_cents' => 0, 'currency' => 'USD', 'duration_days' => 30, 'active' => true]
    );
    config(['reina.license.secret' => 'test-secret-32-chars-minimum-xxxxxxx']);
});

it('registra un usuario nuevo y devuelve token + licencia', function () {
    $response = $this->postJson('/api/auth/register', [
        'name'     => 'Ana López',
        'email'    => 'ana@example.com',
        'password' => 'secret123',
    ]);

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.email', 'ana@example.com')
        ->assertJsonPath('data.license.plan_code', 'trial')
        ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'email'], 'license' => ['key', 'status', 'plan_code', 'expires_at']]]);

    expect(User::where('email', 'ana@example.com')->exists())->toBeTrue();
});

it('rechaza registro con email duplicado (422)', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->postJson('/api/auth/register', [
        'name'     => 'Otro',
        'email'    => 'taken@example.com',
        'password' => 'secret123',
    ])->assertStatus(422)
      ->assertJsonPath('success', false);
});

it('rechaza registro con password corto (422)', function () {
    $this->postJson('/api/auth/register', [
        'name'     => 'Ana',
        'email'    => 'ana@example.com',
        'password' => '123',
    ])->assertStatus(422)
      ->assertJsonValidationErrors(['password']);
});

it('rechaza registro con email inválido (422)', function () {
    $this->postJson('/api/auth/register', [
        'name'     => 'Ana',
        'email'    => 'no-es-email',
        'password' => 'secret123',
    ])->assertStatus(422);
});

it('login con credenciales válidas devuelve token', function () {
    User::factory()->create([
        'email'    => 'ana@example.com',
        'password' => bcrypt('secret123'),
    ]);

    $this->postJson('/api/auth/login', [
        'email'    => 'ana@example.com',
        'password' => 'secret123',
    ])->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonStructure(['data' => ['token', 'user', 'license']]);
});

it('login con credenciales inválidas devuelve 401', function () {
    User::factory()->create([
        'email'    => 'ana@example.com',
        'password' => bcrypt('secret123'),
    ]);

    $this->postJson('/api/auth/login', [
        'email'    => 'ana@example.com',
        'password' => 'wrong',
    ])->assertStatus(401)
      ->assertJsonPath('success', false);
});

it('logout elimina el token actual', function () {
    $user = User::factory()->create();
    $token = $user->createToken('app')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/auth/logout')
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($user->tokens()->count())->toBe(0);
});

it('me devuelve el usuario autenticado', function () {
    $user = User::factory()->create();
    $token = $user->createToken('app')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('data.email', $user->email);
});