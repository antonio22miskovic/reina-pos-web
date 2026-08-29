<?php

declare(strict_types=1);

use App\Actions\Licensing\IssueLifetimeLicenseAction;
use App\Domain\Exceptions\LicenseException;
use App\Models\AuditLog;
use App\Models\License;
use App\Models\Plan;
use App\Models\User;

beforeEach(function () {
    Plan::updateOrCreate(
        ['code' => 'trial'],
        ['name' => 'Prueba 30 días', 'price_cents' => 0, 'currency' => 'USD', 'duration_days' => 30, 'active' => true]
    );
    Plan::updateOrCreate(
        ['code' => 'lifetime'],
        ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]
    );
    config([
        'reina.license.private_key_pem' => file_get_contents(storage_path('private.key')),
        'reina.license.public_key_pem'  => file_get_contents(storage_path('public.key')),
        'reina.license.issuer'          => 'reina-pos-licensing',
        'reina.license.algorithm'       => 'RS256',
    ]);
});

it('emite una licencia lifetime válida', function () {
    $user = User::factory()->create();

    $license = app(IssueLifetimeLicenseAction::class)->execute($user);

    expect($license)->toBeInstanceOf(License::class);
    expect($license->status)->toBe(License::STATUS_LIFETIME);
    expect($license->expires_at)->toBeNull();
    expect($license->plan->code)->toBe('lifetime');
    expect($license->key)->toContain('.');
});

it('lanza LicenseException si el usuario ya tiene una licencia lifetime', function () {
    $user = User::factory()->create();
    app(IssueLifetimeLicenseAction::class)->execute($user);

    expect(fn () => app(IssueLifetimeLicenseAction::class)->execute($user))
        ->toThrow(LicenseException::class);
});

it('revoca la licencia trial previa al emitir la lifetime', function () {
    $user = User::factory()->create();
    $trial = \App\Actions\Licensing\IssueTrialLicenseAction::class;
    $trialLicense = app($trial)->execute($user);

    $lifetime = app(IssueLifetimeLicenseAction::class)->execute($user);

    $trialLicense->refresh();
    expect($trialLicense->status)->toBe(License::STATUS_REVOKED);
    expect($trialLicense->revoked_reason)->toBe('upgraded_to_lifetime');
    expect($lifetime->id)->not->toBe($trialLicense->id);
});

it('registra la emisión en audit_logs', function () {
    $user = User::factory()->create();

    $license = app(IssueLifetimeLicenseAction::class)->execute($user);

    $log = AuditLog::where('target_type', License::class)
        ->where('target_id', $license->id)
        ->where('action', 'license.issued.lifetime')
        ->first();

    expect($log)->not->toBeNull();
    expect($log->actor_id)->toBe($user->id);
});

it('lanza RuntimeException cuando el plan lifetime no está configurado', function () {
    Plan::where('code', 'lifetime')->update(['active' => false]);
    $user = User::factory()->create();

    expect(fn () => app(IssueLifetimeLicenseAction::class)->execute($user))
        ->toThrow(RuntimeException::class);
});