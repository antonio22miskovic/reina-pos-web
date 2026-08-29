<?php

declare(strict_types=1);

use App\Actions\Licensing\IssueTrialLicenseAction;
use App\Domain\Exceptions\LicenseException;
use App\Models\AuditLog;
use App\Models\License;
use App\Models\Plan;
use App\Models\User;

/**
 * Tests unitarios para IssueTrialLicenseAction.
 *
 * Cubre:
 *  - Happy path: emisión correcta de trial_key con expiración a 30 días.
 *  - Conflicto: usuario ya con licencia activa no recibe otra.
 *  - Auditoría: cada emisión escribe en `audit_logs`.
 *  - Configuración: el `trial_duration_days` se lee desde config().
 */
beforeEach(function () {
    // Sembramos el plan trial necesario para que la Action no lance RuntimeException.
    Plan::updateOrCreate(
        ['code' => 'trial'],
        ['name' => 'Prueba 30 días', 'price_cents' => 0, 'currency' => 'USD', 'duration_days' => 30, 'active' => true]
    );

    // Cargamos la private.key real (copiada en B2) al config para que la Action pueda firmar.
    config([
        'reina.license.private_key_pem' => file_get_contents(storage_path('private.key')),
        'reina.license.public_key_pem'  => file_get_contents(storage_path('public.key')),
        'reina.license.issuer'          => 'reina-pos-licensing',
        'reina.license.algorithm'       => 'RS256',
        'reina.license.trial_duration_days' => 30,
    ]);
});

it('emite una licencia trial JWT válida para un usuario sin licencia previa', function () {
    $user = User::factory()->create(['email' => 'ana@example.com']);

    $license = app(IssueTrialLicenseAction::class)->execute($user);

    expect($license)->toBeInstanceOf(License::class);
    expect($license->user_id)->toBe($user->id);
    expect($license->status)->toBe(License::STATUS_ACTIVE);
    expect($license->plan->code)->toBe('trial');
    // El key ahora es un JWT (header.payload.signature).
    expect($license->key)->toContain('.');
    expect(substr_count($license->key, '.'))->toBe(2);
    expect($license->expires_at->isFuture())->toBeTrue();
    expect($license->expires_at->diffInDays($license->issued_at))->toBe(30);
});

it('registra la emisión en audit_logs', function () {
    $user = User::factory()->create();

    $license = app(IssueTrialLicenseAction::class)->execute($user);

    $log = AuditLog::where('target_type', License::class)
        ->where('target_id', $license->id)
        ->where('action', 'license.issued.trial')
        ->first();

    expect($log)->not->toBeNull();
    expect($log->actor_id)->toBe($user->id);
});

it('lanza LicenseException cuando el usuario ya tiene una licencia activa', function () {
    $user = User::factory()->create();
    app(IssueTrialLicenseAction::class)->execute($user);

    expect(fn () => app(IssueTrialLicenseAction::class)->execute($user))
        ->toThrow(LicenseException::class);
});

it('permite emitir una nueva licencia si la anterior fue revocada', function () {
    $user = User::factory()->create();
    $first = app(IssueTrialLicenseAction::class)->execute($user);
    $first->update(['status' => License::STATUS_REVOKED, 'revoked_at' => now(), 'revoked_reason' => 'manual']);

    $second = app(IssueTrialLicenseAction::class)->execute($user);

    expect($second->id)->not->toBe($first->id);
    expect($second->status)->toBe(License::STATUS_ACTIVE);
});

it('lanza RuntimeException cuando el plan trial no está configurado', function () {
    Plan::where('code', 'trial')->update(['active' => false]);
    $user = User::factory()->create();

    expect(fn () => app(IssueTrialLicenseAction::class)->execute($user))
        ->toThrow(RuntimeException::class);
});

it('lanza RuntimeException cuando REINA_LICENSE_PRIVATE_KEY no está definida', function () {
    config(['reina.license.private_key_pem' => null]);
    $user = User::factory()->create();

    expect(fn () => app(IssueTrialLicenseAction::class)->execute($user))
        ->toThrow(RuntimeException::class, 'REINA_LICENSE_PRIVATE_KEY');
});