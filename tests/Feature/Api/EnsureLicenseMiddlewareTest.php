<?php

declare(strict_types=1);

use App\Actions\Licensing\IssueTrialLicenseAction;
use App\Models\License;
use App\Models\Plan;
use App\Models\User;

beforeEach(function () {
    Plan::updateOrCreate(
        ['code' => 'trial'],
        ['name' => 'Prueba 30 días', 'price_cents' => 0, 'currency' => 'USD', 'duration_days' => 30, 'active' => true]
    );
    config(['reina.license.secret' => 'test-secret-32-chars-minimum-xxxxxxx']);
});

it('permite el paso cuando la licencia está activa', function () {
    $user = User::factory()->create();
    app(IssueTrialLicenseAction::class)->execute($user);
    $token = $user->createToken('app')->plainTextToken;

    // Ruta dummy sólo para probar el middleware.
    Route::middleware(['auth:sanctum', 'license'])->get('/api/_test/license-check', function () {
        return response()->json(['ok' => true]);
    });

    $this->withToken($token)
        ->getJson('/api/_test/license-check')
        ->assertOk();
});

it('bloquea (403) cuando el usuario no tiene licencia', function () {
    $user = User::factory()->create();
    $token = $user->createToken('app')->plainTextToken;

    Route::middleware(['auth:sanctum', 'license'])->get('/api/_test/license-check', function () {
        return response()->json(['ok' => true]);
    });

    $this->withToken($token)
        ->getJson('/api/_test/license-check')
        ->assertStatus(403)
        ->assertJsonPath('success', false);
});

it('bloquea (403) cuando la licencia está revocada', function () {
    $user = User::factory()->create();
    $license = app(IssueTrialLicenseAction::class)->execute($user);
    $license->update(['status' => License::STATUS_REVOKED, 'revoked_at' => now(), 'revoked_reason' => 'test']);
    $token = $user->createToken('app')->plainTextToken;

    Route::middleware(['auth:sanctum', 'license'])->get('/api/_test/license-check', function () {
        return response()->json(['ok' => true]);
    });

    $this->withToken($token)
        ->getJson('/api/_test/license-check')
        ->assertStatus(403);
});

it('bloquea (403) cuando la licencia trial expiró', function () {
    $user = User::factory()->create();
    $license = app(IssueTrialLicenseAction::class)->execute($user);
    $license->update(['expires_at' => now()->subDay()]);
    $token = $user->createToken('app')->plainTextToken;

    Route::middleware(['auth:sanctum', 'license'])->get('/api/_test/license-check', function () {
        return response()->json(['ok' => true]);
    });

    $this->withToken($token)
        ->getJson('/api/_test/license-check')
        ->assertStatus(403);
});

it('permite el paso cuando la licencia es lifetime', function () {
    $user = User::factory()->create();
    $license = app(IssueTrialLicenseAction::class)->execute($user);
    $license->update(['status' => License::STATUS_LIFETIME, 'expires_at' => null]);
    $token = $user->createToken('app')->plainTextToken;

    Route::middleware(['auth:sanctum', 'license'])->get('/api/_test/license-check', function () {
        return response()->json(['ok' => true]);
    });

    $this->withToken($token)
        ->getJson('/api/_test/license-check')
        ->assertOk();
});

it('bloquea (401) sin token', function () {
    Route::middleware(['auth:sanctum', 'license'])->get('/api/_test/license-check', function () {
        return response()->json(['ok' => true]);
    });

    $this->getJson('/api/_test/license-check')->assertStatus(401);
});