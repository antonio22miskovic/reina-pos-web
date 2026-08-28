<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    Hash::driver('bcrypt'); // asegurar driver por defecto
});

it('genera 8 recovery codes hasheados (no en plano) en la BD', function () {
    $user = User::factory()->create();

    $codes = $user->generateRecoveryCodes(8);

    expect($codes)->toHaveCount(8);

    // Recuperamos del modelo refrescado para ver lo que se guardó realmente.
    $user->refresh();
    $raw = decrypt($user->two_factor_recovery_codes);
    $stored = json_decode($raw, true);

    expect($stored)->toHaveKey('hashes');
    expect($stored['hashes'])->toHaveCount(8);
    // Ninguno de los códigos en plano debe aparecer como texto en la BD.
    foreach ($codes as $code) {
        expect($raw)->not->toContain($code);
    }
});

it('verifica un código válido y lo marca como usado', function () {
    $user = User::factory()->create();
    $codes = $user->generateRecoveryCodes();
    $valid = $codes[0];

    expect($user->verifyRecoveryCode($valid))->toBeTrue();

    // Reintento: debe fallar (un solo uso).
    expect($user->verifyRecoveryCode($valid))->toBeFalse();
});

it('rechaza un código con typo', function () {
    $user = User::factory()->create();
    $codes = $user->generateRecoveryCodes();
    $invalid = $codes[0] . 'x';

    expect($user->verifyRecoveryCode($invalid))->toBeFalse();
});

it('rechaza un código vacío o sólo espacios', function () {
    $user = User::factory()->create();
    $user->generateRecoveryCodes();

    expect($user->verifyRecoveryCode(''))->toBeFalse();
    expect($user->verifyRecoveryCode('   '))->toBeFalse();
});

it('regenera códigos (invalida los anteriores)', function () {
    $user = User::factory()->create();
    $oldCodes = $user->generateRecoveryCodes();
    $newCodes = $user->generateRecoveryCodes();

    // El viejo ya no debe funcionar.
    expect($user->verifyRecoveryCode($oldCodes[0]))->toBeFalse();
    // El nuevo sí.
    expect($user->verifyRecoveryCode($newCodes[0]))->toBeTrue();

    // Los códigos son distintos.
    expect($newCodes)->not->toBe($oldCodes);
});

it('recoveryCodes() deprecated devuelve [] por seguridad', function () {
    $user = User::factory()->create();
    $user->generateRecoveryCodes();

    expect($user->recoveryCodes())->toBe([]);
});

it('migración transparente: formato viejo (plain text) se regenera', function () {
    $user = User::factory()->create();
    // Simulamos formato viejo: códigos en plano.
    $plainCodes = ['abc123', 'def456'];
    $stored = [];
    foreach ($plainCodes as $c) { $stored[$c] = true; }
    $user->two_factor_recovery_codes = encrypt(json_encode($stored));
    $user->save();

    // Primer intento con un código del formato viejo: falla + regenera.
    expect($user->verifyRecoveryCode('abc123'))->toBeFalse();

    // Después del intento, el formato ya es nuevo (hasheado).
    $user->refresh();
    $raw = decrypt($user->two_factor_recovery_codes);
    $storedNew = json_decode($raw, true);
    expect($storedNew)->toHaveKey('hashes');
    expect($storedNew['hashes'])->toHaveCount(8);
});