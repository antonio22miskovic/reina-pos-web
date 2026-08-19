<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tracking del progreso de onboarding por usuario + licencia.
 *
 * Una fila por `(user_id, license_id)`. Cada `*_sent_at` se setea al enviar
 * el email correspondiente, evitando re-envíos.
 *
 * Si el usuario compra una segunda licencia, se crea una nueva fila para
 * esa licencia (regla #10 del plan — re-emisión por cada compra).
 */
class OnboardingProgress extends Model
{
    protected $fillable = [
        'user_id',
        'license_id',
        'd0_sent_at',
        'd3_sent_at',
        'd7_sent_at',
    ];

    protected $casts = [
        'd0_sent_at' => 'datetime',
        'd3_sent_at' => 'datetime',
        'd7_sent_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    public function markD0Sent(): void
    {
        $this->forceFill(['d0_sent_at' => now()])->save();
    }

    public function markD3Sent(): void
    {
        $this->forceFill(['d3_sent_at' => now()])->save();
    }

    public function markD7Sent(): void
    {
        $this->forceFill(['d7_sent_at' => now()])->save();
    }

    public function shouldSendD3(): bool
    {
        return $this->d3_sent_at === null
            && $this->license?->issued_at
            && $this->license->issued_at->diffInDays(now()) >= 3;
    }

    public function shouldSendD7(): bool
    {
        return $this->d7_sent_at === null
            && $this->license?->issued_at
            && $this->license->issued_at->diffInDays(now()) >= 7;
    }
}