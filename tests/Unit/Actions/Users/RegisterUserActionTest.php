<?php

declare(strict_types=1);

use App\Actions\Users\RegisterUserAction;
use App\Domain\Exceptions\UserRegistrationException;
use App\Models\TrackingEvent;
use App\Models\License;
use App\Models\Plan;
use App\Models\User;

beforeEach(function () {
    Plan::updateOrCreate(
        ['code' => 'trial'],
        ['name' => 'Prueba 30 días', 'price_cents' => 0, 'currency' => 'USD', 'duration_days' => 30, 'active' => true]
    );
    config(['reina.license.secret' => 'test-secret-32-chars-minimum-xxxxxxx']);
    config(['reina.license.trial_duration_days' => 30]);
});

it('registra un usuario nuevo y emite su licencia trial', function () {
    $result = app(RegisterUserAction::class)->execute('Ana López', 'ana@example.com', 'secret123');

    expect($result['user'])->toBeInstanceOf(User::class);
    expect($result['user']->email)->toBe('ana@example.com');
    expect($result['user']->role)->toBe('user');
    expect($result['license'])->toBeInstanceOf(License::class);
    expect($result['license']->status)->toBe(License::STATUS_ACTIVE);
    expect($result['license']->plan->code)->toBe('trial');

    // Fase 8: tracking server-side — register_completed + trial_issued.
    expect(TrackingEvent::where('event_name', 'register_completed')->where('user_id', $result['user']->id)->exists())->toBeTrue();
    expect(TrackingEvent::where('event_name', 'trial_issued')->where('user_id', $result['user']->id)->exists())->toBeTrue();
});

it('hashea la contraseña (no se guarda en texto plano)', function () {
    $result = app(RegisterUserAction::class)->execute('Ana', 'ana@example.com', 'secret123');

    expect($result['user']->password)->not->toBe('secret123');
    expect(Hash::check('secret123', $result['user']->password))->toBeTrue();
});

it('normaliza el email a minúsculas', function () {
    $result = app(RegisterUserAction::class)->execute('Ana', 'ANA@Example.COM', 'secret123');

    expect($result['user']->email)->toBe('ana@example.com');
});

it('rechaza password de menos de 8 caracteres', function () {
    expect(fn () => app(RegisterUserAction::class)->execute('Ana', 'ana@example.com', '1234567'))
        ->toThrow(UserRegistrationException::class);
});

it('rechaza email ya registrado', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    expect(fn () => app(RegisterUserAction::class)->execute('Otro', 'taken@example.com', 'secret123'))
        ->toThrow(UserRegistrationException::class);
});

it('es atómico: si falla la licencia, no se crea el usuario', function () {
    // Forzamos el fallo desactivando el plan trial.
    Plan::where('code', 'trial')->update(['active' => false]);

    try {
        app(RegisterUserAction::class)->execute('Ana', 'ana@example.com', 'secret123');
    } catch (\Throwable $e) {
        // esperado
    }

    expect(User::where('email', 'ana@example.com')->exists())->toBeFalse();
    expect(License::count())->toBe(0);
});