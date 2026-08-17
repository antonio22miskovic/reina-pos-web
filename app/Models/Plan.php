<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo de planes comercializables. Sembrado con trial (gratis) y lifetime (pago único).
 */
class Plan extends Model
{
    use HasFactory;

    public const TRIAL_KEY = 'trial';
    public const LIFETIME_KEY = 'lifetime';

    protected $fillable = [
        'code',
        'name',
        'price_cents',
        'currency',
        'duration_days',
        'active',
    ];

    protected $casts = [
        'price_cents' => 'integer',
        'duration_days' => 'integer',
        'active' => 'boolean',
    ];

    /**
     * Licencias emitidas bajo este plan.
     */
    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }
}