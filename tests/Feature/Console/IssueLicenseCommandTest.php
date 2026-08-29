<?php

declare(strict_types=1);

use App\Console\Commands\IssueLicense;
use App\Models\Plan;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

beforeEach(function () {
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

if (!function_exists('decodeForTest')) {
    function decodeForTest(string $jwt): object
    {
        return JWT::decode($jwt, new Key(config('reina.license.public_key_pem'), 'RS256'));
    }
}

it('imprime un JWT firmado y devuelve 0', function () {
    User::factory()->create(['email' => 'cli-test@example.com']);

    $this->artisan(IssueLicense::class, ['email' => 'cli-test@example.com'])
        ->expectsOutputToContain('── Licencia Reina POS ─')
        ->expectsOutputToContain('cli-test@example.com')
        ->assertExitCode(0);
});

it('el JWT emitido contiene exp cuando days=30', function () {
    User::factory()->create(['email' => 'cli-exp@example.com']);

    \Illuminate\Support\Facades\Artisan::call('license:issue', [
        'email' => 'cli-exp@example.com',
        '--days' => 30,
    ]);
    $output = \Illuminate\Support\Facades\Artisan::output();

    preg_match('/eyJ[A-Za-z0-9_-]+\.eyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+/', $output, $m);
    expect($m)->not->toBeEmpty();

    $payload = decodeForTest($m[0]);
    expect(property_exists($payload, 'exp'))->toBeTrue();
    expect($payload->businessId)->toBe('CLIEXP@EXAMPLE.COM'); // el '-' del email se elimina
    expect($payload->iss)->toBe('reina-pos-licensing');
});

it('el JWT emitido NO contiene exp cuando days=0 (vitalicia)', function () {
    User::factory()->create(['email' => 'cli-lifetime@example.com']);

    \Illuminate\Support\Facades\Artisan::call('license:issue', [
        'email' => 'cli-lifetime@example.com',
        '--days' => 0,
    ]);
    $output = \Illuminate\Support\Facades\Artisan::output();

    preg_match('/eyJ[A-Za-z0-9_-]+\.eyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+/', $output, $m);
    expect($m)->not->toBeEmpty();

    $payload = decodeForTest($m[0]);
    expect(property_exists($payload, 'exp'))->toBeFalse();
});

it('falla con exit 1 si el usuario no existe', function () {
    $this->artisan(IssueLicense::class, ['email' => 'no-existe@example.com'])
        ->expectsOutputToContain('No existe un usuario')
        ->assertExitCode(1);
});

it('falla con exit 1 si days es negativo', function () {
    $this->artisan(IssueLicense::class, ['email' => 'x@x.com', '--days' => -5])
        ->expectsOutputToContain('--days debe ser')
        ->assertExitCode(1);
});