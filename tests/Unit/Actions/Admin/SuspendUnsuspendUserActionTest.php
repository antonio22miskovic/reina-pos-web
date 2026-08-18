<?php

declare(strict_types=1);

use App\Actions\Admin\SuspendUserAction;
use App\Actions\Admin\UnsuspendUserAction;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

beforeEach(function () {
    if (!\Spatie\Permission\Models\Role::where('name', 'super_admin')->exists()) {
        \Spatie\Permission\Models\Role::create(['name' => 'super_admin', 'guard_name' => 'web']);
    }
    config(['reina.admin.max_suspend_days' => 30]);
});

it('suspende a un usuario con razón válida y duración dentro del límite', function () {
    $admin = User::factory()->create();
    $admin->syncRoles(['super_admin']);

    $target = User::factory()->create();
    $target->createToken('app')->plainTextToken;

    $result = app(SuspendUserAction::class)->execute(
        $target, $admin, 7, 'Usuario reportado por comportamiento fraudulento'
    );

    expect($result->suspended_until->isFuture())->toBeTrue();
    expect($result->suspended_until->diffInDays(now()) >= 6 && $result->suspended_until->diffInDays(now()) <= 7)->toBeTrue();
    expect($result->suspended_reason)->toBe('Usuario reportado por comportamiento fraudulento');

    // Tokens revocados.
    expect(PersonalAccessToken::where('tokenable_id', $target->id)->count())->toBe(0);

    // Audit log registrado.
    expect(\App\Models\AuditLog::where('action', 'user.suspended')->where('target_id', $target->id)->exists())->toBeTrue();
});

it('rechaza razón con menos de 10 caracteres', function () {
    $admin = User::factory()->create();
    $admin->syncRoles(['super_admin']);
    $target = User::factory()->create();

    expect(fn () => app(SuspendUserAction::class)->execute($target, $admin, 7, 'corto'))
        ->toThrow(\App\Domain\Exceptions\AdminActionException::class);
});

it('rechaza duración > 30 días si actor NO es super_admin', function () {
    $admin = User::factory()->create();
    // sin rol super_admin
    $target = User::factory()->create();

    expect(fn () => app(SuspendUserAction::class)->execute($target, $admin, 60, 'Motivo suficiente para suspender'))
        ->toThrow(\App\Domain\Exceptions\AdminActionException::class, 'duración');
});

it('permite duración > 30 días si actor ES super_admin', function () {
    $admin = User::factory()->create();
    $admin->syncRoles(['super_admin']);
    $target = User::factory()->create();

    $result = app(SuspendUserAction::class)->execute($target, $admin, 90, 'Caso grave requiere suspensión larga');
    expect($result->suspended_until->diffInDays(now()) >= 89)->toBeTrue();
});

it('reactiva (unsuspend) a un usuario previamente suspendido', function () {
    $admin = User::factory()->create();
    $admin->syncRoles(['super_admin']);
    $target = User::factory()->create();
    $target->forceFill([
        'suspended_until' => now()->addDays(5),
        'suspended_reason' => 'Cobro duplicado',
    ])->save();

    $result = app(UnsuspendUserAction::class)->execute($target, $admin);

    expect($result->suspended_until)->toBeNull();
    expect($result->suspended_reason)->toBeNull();
    expect(\App\Models\AuditLog::where('action', 'user.unsuspended')->where('target_id', $target->id)->exists())->toBeTrue();
});

it('rechaza unsuspend de usuario no suspendido', function () {
    $admin = User::factory()->create();
    $admin->syncRoles(['super_admin']);
    $target = User::factory()->create(); // no suspendido

    expect(fn () => app(UnsuspendUserAction::class)->execute($target, $admin))
        ->toThrow(\App\Domain\Exceptions\AdminActionException::class, 'no está suspendido');
});