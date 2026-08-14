<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Transacción contable (cobro o reembolso) ligada a un pago y un usuario.
 */
class Transaction extends Model
{
    use HasFactory;

    public const TYPE_CHARGE = 'charge';
    public const TYPE_REFUND = 'refund';

    protected $fillable = [
        'payment_id',
        'user_id',
        'type',
        'amount_cents',
        'currency',
        'gateway',
        'gateway_tx_id',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}