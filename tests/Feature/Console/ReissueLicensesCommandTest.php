<?php

declare(strict_types=1);

use App\Console\Commands\ReissueLicenses;
use App\Models\License;
use App\Models\Plan;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

if (!function_exists('decodeForTest')) {
    function decodeForTest(string $jwt): object
    {
        return JWT::decode($jwt, new Key(config('reina.license.public_key_pem'), 'RS256'));
    }
}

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

it('regenera la licencia activa de un usuario y la key pasa a ser un JWT', function () {
    $user = User::factory()->create(['email' => 'reissue1@example.com']);

    $license = License::create([
        'user_id'    => $user->id,
        'plan_id'    => Plan::where('code', 'trial')->value('id'),
        'key'        => 'legacy-hmac-key-not-valid-for-jwt',
        'status'     => License::STATUS_ACTIVE,
        'issued_at'  => now()->subDays(5),
        'expires_at' => now()->addDays(25),
    ]);

    $this->artisan(ReissueLicenses::class, ['--email' => $user->email])
        ->expectsOutputToContain('regenerada')
        ->assertExitCode(0);

    $license->refresh();
    expect($license->key)->not->toBe('legacy-hmac-key-not-valid-for-jwt');
    expect(substr_count($license->key, '.'))->toBe(2);

    $payload = JWT::decode($license->key, new Key(config('reina.license.public_key_pem'), 'RS256'));
    expect(property_exists($payload, 'exp'))->toBeTrue();
    expect($payload->businessId)->toBe('REISSUE1@EXAMPLE.COM');
    expect($payload->iss)->toBe('reina-pos-licensing');
});

it('regenera TODAS las licencias activas con --all y omite revocadas', function () {
    $users = User::factory()->count(3)->create();
    foreach ($users as $u) {
        License::create([
            'user_id' => $u->id,
            'plan_id' => Plan::where('code', 'lifetime')->value('id'),
            'key'     => 'legacy-key-' . $u->id,
            'status'  => License::STATUS_LIFETIME,
            'issued_at' => now(),
            'expires_at' => null,
        ]);
    }

    $revokedUser = User::factory()->create();
    License::create([
        'user_id' => $revokedUser->id,
        'plan_id' => Plan::where('code', 'lifetime')->value('id'),
        'key'     => 'revoked-key',
        'status'  => License::STATUS_REVOKED,
        'issued_at' => now(),
        'expires_at' => null,
    ]);

    \Illuminate\Support\Facades\Artisan::call('license:reissue', ['--all' => true]);
    $output = \Illuminate\Support\Facades\Artisan::output();

    expect($output)->toContain('Total: 3');

    foreach ($users as $u) {
        $lic = License::where('user_id', $u->id)->first();
        expect($lic->key)->not->toContain('legacy-key');
        expect(substr_count($lic->key, '.'))->toBe(2);
    }

    expect(License::where('user_id', $revokedUser->id)->value('key'))->toBe('revoked-key');
});

it('falla con exit 1 si no se pasa --email ni --all', function () {
    $this->artisan(ReissueLicenses::class)
        ->expectsOutputToContain('Especificá')
        ->assertExitCode(1);
});