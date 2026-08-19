<?php

declare(strict_types=1);

use App\Actions\Licensing\GenerateDownloadLinkAction;
use App\Models\DownloadToken;
use App\Models\User;

beforeEach(function () {
    config(['reina.download_token_ttl_hours' => 24]);
});

it('emite un nuevo token para el usuario', function () {
    $user = User::factory()->create();

    [$plain, $token] = app(GenerateDownloadLinkAction::class)->execute($user);

    expect($plain)->toHaveLength(64); // 32 bytes hex
    expect($token->user_id)->toBe($user->id);
    expect($token->token_hash)->toBe(hash('sha256', $plain));
    expect($token->expires_at->isFuture())->toBeTrue();
    expect($token->used_at)->toBeNull();
    expect($token->revoked_at)->toBeNull();
});

it('revoca los tokens activos previos del usuario', function () {
    $user = User::factory()->create();

    [$plain1, $token1] = app(GenerateDownloadLinkAction::class)->execute($user);
    [$plain2, $token2] = app(GenerateDownloadLinkAction::class)->execute($user);

    $token1->refresh();
    expect($token1->revoked_at)->not->toBeNull();
    expect($token1->isUsable())->toBeFalse();
    expect($token2->isUsable())->toBeTrue();
});

it('respeta el TTL configurado', function () {
    config(['reina.download_token_ttl_hours' => 1]);
    $user = User::factory()->create();

    [$plain, $token] = app(GenerateDownloadLinkAction::class)->execute($user);

    // expires_at debe ser ~1h en el futuro.
    $secondsUntilExpiry = $token->expires_at->getTimestamp() - now()->getTimestamp();
    expect($secondsUntilExpiry)->toBeGreaterThan(3500); // > ~58min
    expect($secondsUntilExpiry)->toBeLessThanOrEqual(3700); // <= 61.7min (incluye drift)
});

it('cada usuario tiene sólo 1 token activo a la vez', function () {
    $user = User::factory()->create();

    // Generar 3 seguidos.
    [$a] = app(GenerateDownloadLinkAction::class)->execute($user);
    [$b] = app(GenerateDownloadLinkAction::class)->execute($user);
    [$c] = app(GenerateDownloadLinkAction::class)->execute($user);

    $activeCount = DownloadToken::where('user_id', $user->id)
        ->whereNull('used_at')
        ->whereNull('revoked_at')
        ->where('expires_at', '>', now())
        ->count();
    expect($activeCount)->toBe(1);
});