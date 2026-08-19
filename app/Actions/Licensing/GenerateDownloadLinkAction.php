<?php

namespace App\Actions\Licensing;

use App\Models\DownloadToken;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Emite un nuevo magic link de descarga del instalador `.exe`.
 *
 * Reglas:
 *  - Genera un token opaco de 32 bytes hex (64 chars).
 *  - Guarda **sólo el hash SHA-256** del token en DB.
 *  - Revoca TODOS los tokens activos previos del mismo usuario (`.
 *  - Expira en `REINA_DOWNLOAD_TOKEN_TTL_HOURS` (default 24h).
 *
 * Retorna [token_en_claro, modelo_persistido] — el caller (controlador, email)
 * debe usar `token_en_claro` UNA sola vez para construir la URL.
 */
class GenerateDownloadLinkAction
{
    public function execute(User $user): array
    {
        $ttlHours = (int) config('reina.download_token_ttl_hours', 24);

        return DB::transaction(function () use ($user, $ttlHours) {
            // Revocar los anteriores.
            DownloadToken::where('user_id', $user->id)
                ->whereNull('used_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            $plainToken = bin2hex(random_bytes(32)); // 64 chars hex = 256 bits entropía
            $hash = hash('sha256', $plainToken);
            $expiresAt = Carbon::now()->addHours($ttlHours);

            $token = DownloadToken::create([
                'user_id'    => $user->id,
                'token_hash' => $hash,
                'expires_at' => $expiresAt,
            ]);

            return [$plainToken, $token];
        });
    }
}