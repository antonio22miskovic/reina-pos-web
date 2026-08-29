<?php

declare(strict_types=1);

use App\Actions\Licensing\GenerateSignedLicenseKey;
use App\Models\Plan;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

beforeEach(function () {
    Plan::updateOrCreate(
        ['code' => 'lifetime'],
        ['name' => 'Licencia de por vida', 'price_cents' => 14900, 'currency' => 'USD', 'duration_days' => null, 'active' => true]
    );
    Plan::updateOrCreate(
        ['code' => 'trial'],
        ['name' => 'Prueba 30 días', 'price_cents' => 0, 'currency' => 'USD', 'duration_days' => 30, 'active' => true]
    );

    // Leemos la private.key real que copiamos en B2 y la exponemos al config.
    $pem = file_get_contents(storage_path('private.key'));
    config([
        'reina.license.private_key_pem' => $pem,
        'reina.license.public_key_pem'  => file_get_contents(storage_path('public.key')),
        'reina.license.issuer'          => 'reina-pos-licensing',
        'reina.license.algorithm'       => 'RS256',
    ]);
});

function decodeForTest(string $jwt): object
{
    return JWT::decode($jwt, new Key(config('reina.license.public_key_pem'), 'RS256'));
}

it('genera un JWT con payload iss/iat/businessId/hwId', function () {
    $user = User::factory()->create(['email' => 'ana@example.com']);

    $jwt = app(GenerateSignedLicenseKey::class)->execute($user, days: 30);

    $payload = decodeForTest($jwt);

    expect($payload->iss)->toBe('reina-pos-licensing');
    expect($payload->iat)->toBeInt();
    expect($payload->businessId)->toBe('ANA@EXAMPLE.COM'); // email en mayúsculas, sin guiones
    expect($payload->hwId)->toBe('');
    expect(property_exists($payload, 'exp'))->toBeTrue(); // porque days > 0
});

it('omite el campo exp cuando days es null (licencia vitalicia)', function () {
    $user = User::factory()->create();

    $jwt = app(GenerateSignedLicenseKey::class)->execute($user, days: null);

    $payload = decodeForTest($jwt);
    expect(property_exists($payload, 'exp'))->toBeFalse();
});

it('omite el campo exp cuando days es 0', function () {
    $user = User::factory()->create();

    $jwt = app(GenerateSignedLicenseKey::class)->execute($user, days: 0);

    $payload = decodeForTest($jwt);
    expect(property_exists($payload, 'exp'))->toBeFalse();
});

it('lanza RuntimeException si la private_key_pem no está configurada', function () {
    config(['reina.license.private_key_pem' => null]);
    $user = User::factory()->create();

    expect(fn () => app(GenerateSignedLicenseKey::class)->execute($user))
        ->toThrow(RuntimeException::class, 'REINA_LICENSE_PRIVATE_KEY');
});