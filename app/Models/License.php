<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Licencia emitida a un usuario. Una licencia activa por usuario (regla de unicidad lógica).
 */
class License extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_LIFETIME = 'lifetime';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REVOKED = 'revoked';

    protected $fillable = [
        'user_id',
        'plan_id',
        'key',
        'status',
        'issued_at',
        'expires_at',
        'machine_fingerprint',
        'revoked_at',
        'revoked_reason',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Determina si la licencia está vigente para su uso en el sistema.
     */
    public function isUsable(): bool
    {
        if (in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_LIFETIME], true)) {
            return $this->status === self::STATUS_LIFETIME || ($this->expires_at && $this->expires_at->isFuture());
        }
        return false;
    }
}