<?php

declare(strict_types=1);

use App\Actions\Licensing\GenerateDownloadLinkAction;
use App\Models\DownloadToken;
use App\Models\User;

beforeEach(function () {
    config([
        'reina.desktop_download_url' => 'https://downloads.example.com/installer.exe',
    ]);
});

it('token válido redirige 302 a la URL externa y marca used_at', function () {
    $user = User::factory()->create();
    [$plain, $token] = app(GenerateDownloadLinkAction::class)->execute($user);

    $response = $this->get("/api/download/{$plain}");

    $response->assertRedirect('https://downloads.example.com/installer.exe');
    $response->assertStatus(302);

    $token->refresh();
    expect($token->used_at)->not->toBeNull();
});

it('token con firma inválida → 404', function () {
    $response = $this->get('/api/download/abcdef1234567890abcdef1234567890');

    $response->assertStatus(404);
});

it('token ya usado → 410 Gone', function () {
    $user = User::factory()->create();
    [$plain, $token] = app(GenerateDownloadLinkAction::class)->execute($user);

    // Primer uso: exitoso.
    $this->get("/api/download/{$plain}")->assertRedirect();

    // Segundo uso: falla.
    $this->get("/api/download/{$plain}")->assertStatus(410);
});

it('token expirado → 410 Gone', function () {
    $user = User::factory()->create();
    [$plain, $token] = app(GenerateDownloadLinkAction::class)->execute($user);

    // Forzar expiración.
    $token->update(['expires_at' => now()->subMinute()]);

    $this->get("/api/download/{$plain}")->assertStatus(410);
});

it('token revocado → 410 Gone', function () {
    $user = User::factory()->create();
    [$plain, $token] = app(GenerateDownloadLinkAction::class)->execute($user);
    $token->update(['revoked_at' => now()]);

    $this->get("/api/download/{$plain}")->assertStatus(410);
});

it('emite token nuevo desde /api/me/download-token autenticado', function () {
    $user = User::factory()->create();
    $token = $user->createToken('app')->plainTextToken;

    $response = $this->withToken($token)
        ->getJson('/api/me/download-token');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.expires_in_hours', 24);

    expect(DownloadToken::where('user_id', $user->id)->whereNull('used_at')->count())->toBe(1);
});

it('rechaza /api/me/download-token sin auth', function () {
    $this->getJson('/api/me/download-token')->assertStatus(401);
});

it('devuelve 503 si REINA_DESKTOP_DOWNLOAD_URL no está configurado', function () {
    config(['reina.desktop_download_url' => null]);

    $user = User::factory()->create();
    [$plain, $token] = app(GenerateDownloadLinkAction::class)->execute($user);

    $response = $this->get("/api/download/{$plain}");
    $response->assertStatus(503);
});