<?php

namespace App\Actions\Payments;

use App\Actions\Licensing\IssueLifetimeLicenseAction;
use App\Domain\Exceptions\OrderException;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Notifications\PaymentApprovedNotification;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Aprueba un pago MANUAL (Pago Móvil / Zelle) verificado por un admin.
 *
 * Diferencias con ApprovePaymentAction (webhook):
 *  - Recibe `actor_id` del admin que aprueba.
 *  - Sólo aplica a gateways manuales (pago_movil / zelle).
 *  - Registra el admin en audit_logs.
 *  - En el email menciona que fue aprobado manualmente.
 *
 * Reglas:
 *  - Sólo `pending_review` puede ser aprobado.
 *  - `Order` debe ser `pending` o `rejected` (reintento).
 *  - Plan debe ser `lifetime`.
 *  - Idempotente: si ya está `paid`, devuelve `already_processed=true`.
 */
class ApproveManualPaymentAction
{
    public function execute(Payment $payment, User $actor, ?string $reviewNote = null): array
    {
        $order = $payment->order;

        if (!$order) {
            throw new InvalidArgumentException('El pago no tiene una orden asociada.');
        }

        if (!in_array($payment->gateway, [Payment::GATEWAY_PAGO_MOVIL, Payment::GATEWAY_ZELLE], true)) {
            throw new InvalidArgumentException('ApproveManualPaymentAction sólo aplica a pagos manuales.');
        }

        // Idempotencia: si ya está pagado, devolvemos el estado actual sin reprocesar.
        if ($payment->status === Payment::STATUS_PAID) {
            return [
                'already_processed' => true,
                'payment'           => $payment->refresh(),
                'order'             => $order->refresh(),
                'license'           => $order->user?->activeLicense,
            ];
        }

        if ($payment->status !== Payment::STATUS_PENDING_REVIEW) {
            throw new InvalidArgumentException("Sólo se pueden aprobar pagos en pending_review (actual: {$payment->status}).");
        }

        if ($order->plan->code !== Plan::LIFETIME_KEY) {
            throw new InvalidArgumentException('ApproveManualPaymentAction sólo aplica a órdenes del plan lifetime.');
        }

        return DB::transaction(function () use ($payment, $order, $actor, $reviewNote) {
            /** @var User $user */
            $user = $order->user;

            // 1) Marcar el pago como paid.
            $payment->update([
                'status'       => Payment::STATUS_PAID,
                'reviewed_by'  => $actor->id,
                'reviewed_at'  => now(),
                'review_note'  => $reviewNote,
            ]);

            // 2) Marcar la orden como paid (si no lo estaba ya).
            if ($order->status !== Order::STATUS_PAID) {
                $order->update([
                    'status'  => Order::STATUS_PAID,
                    'paid_at' => now(),
                ]);
            }

            // 3) Emitir (o devolver existente) la licencia lifetime.
            /** @var IssueLifetimeLicenseAction $issuer */
            $issuer = app(IssueLifetimeLicenseAction::class);
            try {
                $license = $issuer->execute($user);
            } catch (\App\Domain\Exceptions\LicenseException $e) {
                $license = $user->activeLicense;
            }

            // 4) Registrar transacción contable.
            \App\Models\Transaction::create([
                'payment_id'    => $payment->id,
                'user_id'       => $user->id,
                'type'          => \App\Models\Transaction::TYPE_CHARGE,
                'amount_cents'  => $payment->amount_cents,
                'currency'      => $payment->currency,
                'gateway'       => $payment->gateway,
                'gateway_tx_id' => $payment->reference,
            ]);

            // 5) Audit log con el admin como actor.
            AuditLog::create([
                'actor_id'    => $actor->id,
                'action'      => 'payment.approved.manual.' . $payment->gateway,
                'target_type' => Payment::class,
                'target_id'   => $payment->id,
                'after'       => [
                    'order_id'       => $order->id,
                    'license_id'     => $license?->id,
                    'amount_cents'   => $payment->amount_cents,
                    'review_note'    => $reviewNote,
                    'actor_email'    => $actor->email,
                ],
                'ip'          => request()?->ip(),
                'created_at'  => now(),
            ]);

            // 6) Notificar al usuario.
            if ($license) {
                $user->notify(new PaymentApprovedNotification($payment, $order, $license));
            }

            return [
                'already_processed' => false,
                'payment'           => $payment,
                'order'             => $order,
                'license'           => $license,
            ];
        });
    }
}