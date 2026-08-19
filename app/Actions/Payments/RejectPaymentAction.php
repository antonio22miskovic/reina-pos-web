<?php

namespace App\Actions\Payments;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentRejectedNotification;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Rechaza un pago MANUAL (Pago Móvil / Zelle) pendiente de revisión.
 *
 * Reglas:
 *  - Sólo aplica a pagos en `pending_review` (NO a Stripe/Binance, esos siguen su flujo).
 *  - `review_note` es **obligatorio** y mínimo 5 caracteres.
 *  - Marca `Payment rejected` + `Order rejected`.
 *  - Registra `actor_id` (admin que rechazó) + `review_note` en `audit_logs`.
 *  - Envía email al usuario con el motivo + link a `/billing/upgrade` para reintentar.
 */
class RejectPaymentAction
{
    public const MIN_NOTE_LENGTH = 5;

    public function execute(Payment $payment, User $actor, string $reviewNote): Payment
    {
        if (!in_array($payment->gateway, [Payment::GATEWAY_PAGO_MOVIL, Payment::GATEWAY_ZELLE], true)) {
            throw new InvalidArgumentException('RejectPaymentAction sólo aplica a pagos manuales.');
        }

        if ($payment->status !== Payment::STATUS_PENDING_REVIEW) {
            throw new InvalidArgumentException("Sólo se pueden rechazar pagos en pending_review (actual: {$payment->status}).");
        }

        $note = trim($reviewNote);
        if (strlen($note) < self::MIN_NOTE_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'La nota de revisión debe tener al menos %d caracteres.',
                self::MIN_NOTE_LENGTH,
            ));
        }

        return DB::transaction(function () use ($payment, $actor, $note) {
            $payment->update([
                'status'      => Payment::STATUS_REJECTED,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);

            /** @var Order $order */
            $order = $payment->order;
            if ($order && $order->status !== Order::STATUS_REJECTED) {
                $order->update(['status' => Order::STATUS_REJECTED]);
            }

            AuditLog::create([
                'actor_id'    => $actor->id,
                'action'      => 'payment.rejected.manual.' . $payment->gateway,
                'target_type' => Payment::class,
                'target_id'   => $payment->id,
                'after'       => [
                    'order_id'    => $order?->id,
                    'review_note' => $note,
                    'actor_email' => $actor->email,
                ],
                'ip'          => request()?->ip(),
                'created_at'  => now(),
            ]);

            if ($order && $order->user) {
                $order->user->notify(new PaymentRejectedNotification($payment, $order, $note));
            }

            // Tracking server-side.
            app(\App\Actions\Tracking\ServerSideTracker::class)->track(
                eventName: 'payment_rejected',
                properties: [
                    'gateway'   => $payment->gateway,
                    'reason'    => $note,
                ],
                userId: $order?->user?->id,
            );

            return $payment;
        });
    }
}