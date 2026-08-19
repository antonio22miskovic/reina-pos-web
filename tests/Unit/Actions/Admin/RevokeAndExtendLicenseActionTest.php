<?php

declare(strict_types=1);

use App\Actions\Licensing\ExtendTrialAction;
use App\Actions\Licensing\RevokeLicenseAction;
use App\Models\TrackingEvent;
use App\Actions\Licensing\IssueTrialLicenseAction;
use App\Domain\Exceptions\AdminActionException;
use App\Models\AuditLog;
use App\Models\License;
use App\Models\Plan;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (['super_admin', 'finance', 'support'] as $r) {
        Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
    }
    Plan::updateOrCreate(
        ['code' => 'trial'],
        ['name' => 'Prueba 30 días', 'price_cents' => 0, 'currency' => 'USD', 'duration_days' => 30, 'active' => true]
    );
    Plan::updateOrCreate(
        ['code' => 'lifetime'],
        ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]
    );
    config(['reina.license.secret' => 'test-secret-32-chars-minimum-xxxxxxx']);
});

function makeLicenseFor(string $code, string $status): array
{
    $user = User::factory()->create();
    $license = new License();
    $license->user_id = $user->id;
    $license->plan_id = Plan::where('code', $code)->value('id');
    $license->key = 'test-key-' . uniqid();
    $license->status = $status;
    $license->issued_at = now();
    $license->expires_at = $code === 'trial' ? now()->addDays(30) : null;
    $license->save();
    return [$user, $license];
}

// ================================================================
// RevokeLicenseAction
// ================================================================

it('revoca una licencia trial con razón opcional', function () {
    [$user, $license] = makeLicenseFor('trial', 'active');
    $admin = User::factory()->create();

    $result = app(RevokeLicenseAction::class)->execute($license, $admin, 'Cobro duplicado');

    expect($result->status)->toBe(License::STATUS_REVOKED);
    expect($result->revoked_reason)->toBe('Cobro duplicado');
    expect(AuditLog::where('action', 'license.revoked.admin')->where('target_id', $license->id)->exists())->toBeTrue();
});

it('revoca una licencia lifetime CON razón ≥10 chars', function () {
    [$user, $license] = makeLicenseFor('lifetime', 'active');
    $admin = User::factory()->create();

    $result = app(RevokeLicenseAction::class)->execute($license, $admin, 'Fraude confirmado en la compra');

    expect($result->status)->toBe(License::STATUS_REVOKED);
});

it('rechaza revocar lifetime con razón corta', function () {
    [$user, $license] = makeLicenseFor('lifetime', 'lifetime');
    $admin = User::factory()->create();

    expect(fn () => app(RevokeLicenseAction::class)->execute($license, $admin, 'corto'))
        ->toThrow(AdminActionException::class);
});

it('rechaza revocar una licencia ya revocada', function () {
    [$user, $license] = makeLicenseFor('trial', 'revoked');
    $admin = User::factory()->create();

    expect(fn () => app(RevokeLicenseAction::class)->execute($license, $admin, 'Motivo válido aquí'))
        ->toThrow(RuntimeException::class, 'ya está revocada');
});

// ================================================================
// ExtendTrialAction
// ================================================================

it('extiende una licencia trial', function () {
    [$user, $license] = makeLicenseFor('trial', 'active');
    $admin = User::factory()->create();
    $originalExpiry = $license->expires_at->copy();

    $result = app(ExtendTrialAction::class)->execute($license, $admin, 14);

    // Diff entre timestamp puede variar por segundos; verificamos que se extendió entre 13-15 días.
    $daysDiff = abs($result->expires_at->diffInDays($originalExpiry, false));
    expect($daysDiff >= 13.9 && $daysDiff <= 14.1)->toBeTrue();
    expect(AuditLog::where('action', 'license.extended.admin')->where('target_id', $license->id)->exists())->toBeTrue();
});

it('rechaza extender una licencia lifetime', function () {
    [$user, $license] = makeLicenseFor('lifetime', 'active');
    $admin = User::factory()->create();

    expect(fn () => app(ExtendTrialAction::class)->execute($license, $admin, 14))
        ->toThrow(RuntimeException::class);
});

it('rechaza extender más de 60 días acumulados si actor no es super_admin', function () {
    [$user, $license] = makeLicenseFor('trial', 'active');
    $license->update(['expires_at' => now()->addDays(50)]);
    $admin = User::factory()->create();

    // +20 días = 70 totales → supera 60.
    expect(fn () => app(ExtendTrialAction::class)->execute($license, $admin, 20))
        ->toThrow(AdminActionException::class);
});

it('permite extender > 60 días si actor ES super_admin', function () {
    [$user, $license] = makeLicenseFor('trial', 'active');
    $license->update(['expires_at' => now()->addDays(50)]);
    $admin = User::factory()->create();
    $admin->syncRoles(['super_admin']);

    $result = app(ExtendTrialAction::class)->execute($license, $admin, 20);
    expect($result->expires_at->diffInDays(now()) >= 69)->toBeTrue();
});

it('rechaza días fuera de rango (1-365)', function () {
    [$user, $license] = makeLicenseFor('trial', 'active');
    $admin = User::factory()->create();

    expect(fn () => app(ExtendTrialAction::class)->execute($license, $admin, 0))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => app(ExtendTrialAction::class)->execute($license, $admin, 500))
        ->toThrow(InvalidArgumentException::class);
});