<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pago asociado a una orden. Aplica a gateways automáticos y manuales.
 */
class Payment extends Model
{
    use HasFactory;

    public const GATEWAY_STRIPE = 'stripe';
    public const GATEWAY_BINANCE = 'binance';
    public const GATEWAY_PAGO_MOVIL = 'pago_movil';
    public const GATEWAY_ZELLE = 'zelle';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_PAID = 'paid';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'order_id',
        'gateway',
        'status',
        'reference',
        'sender_email',
        'sender_phone',
        'amount_cents',
        'currency',
        'expires_at',
        'reviewed_by',
        'reviewed_at',
        'review_note',
        'gateway_payload',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
        'expires_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'gateway_payload' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Etiqueta humana del gateway para mostrar en UIs y emails.
     */
    public function gatewayLabel(): string
    {
        return match ($this->gateway) {
            self::GATEWAY_STRIPE     => 'Stripe',
            self::GATEWAY_BINANCE    => 'Binance Pay',
            self::GATEWAY_PAGO_MOVIL => 'Pago Móvil',
            self::GATEWAY_ZELLE      => 'Zelle',
            default                  => ucfirst($this->gateway),
        };
    }
}