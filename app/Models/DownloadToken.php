<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * Token opaco (SHA-256) para descarga del instalador `.exe` de Reina POS.
 *
 * Flujo:
 *  - `GenerateDownloadLinkAction` crea un token, guarda SOLO su hash en DB.
 *  - El token en texto plano se devuelve UNA vez al usuario vía email.
 *  - `DownloadController` rehashea y compara contra `token_hash`.
 *
 * Estado:
 *  - `used_at = null, revoked_at = null, expires_at > now()` → activo.
 *  - `used_at` se setea en el primer click (one-time).
 *  - `revoked_at` lo setea el admin al regenerar otro token.
 */
class DownloadToken extends Model
{
    protected $fillable = [
        'user_id',
        'token_hash',
        'expires_at',
        'used_at',
        'revoked_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at'    => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isUsable(): bool
    {
        return $this->used_at === null
            && $this->revoked_at === null
            && $this->expires_at->isFuture();
    }

    /**
     * Busca el token activo cuyo hash coincide con el valor plain.
     */
    public static function findValid(string $plain): ?self
    {
        $hash = hash('sha256', $plain);
        /** @var self|null $token */
        $token = self::where('token_hash', $hash)->first();
        return $token && $token->isUsable() ? $token : null;
    }

    public function markUsed(): void
    {
        if ($this->used_at !== null) {
            throw new RuntimeException('El token ya fue utilizado.');
        }
        $this->update(['used_at' => now()]);
    }
}