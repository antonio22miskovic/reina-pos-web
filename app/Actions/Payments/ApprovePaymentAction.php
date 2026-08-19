<?php

namespace App\Actions\Payments;

use App\Actions\Licensing\IssueLifetimeLicenseAction;
use App\Models\AuditLog;
use App\Models\License;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Notifications\PaymentApprovedNotification;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Aprueba un pago automático (Stripe / Binance) y emite la licencia lifetime.
 *
 * Idempotente: si el `Payment` ya está `paid`, no hace nada y devuelve el estado actual.
 * Si la `Order` ya está `paid`, no re-emite licencia.
 *
 * Reglas:
 *  - Sólo aplica a pagos automáticos (Stripe, Binance).
 *  - Sólo aplica a `Order` con plan `lifetime`.
 *  - Marca `Payment paid` + `Order paid`.
 *  - Emite `License` lifetime vía `IssueLifetimeLicenseAction` (revoca trial previa).
 *  - Notifica al usuario (PaymentApprovedNotification con datos del pago + licencia).
 *  - Escribe `audit_logs`.
 */
class ApprovePaymentAction
{
    public function execute(Payment $payment, array $gatewayPayload = []): array
    {
        $order = $payment->order;

        if (!$order) {
            throw new InvalidArgumentException('El pago no tiene una orden asociada.');
        }

        if (!in_array($payment->gateway, [Payment::GATEWAY_STRIPE, Payment::GATEWAY_BINANCE], true)) {
            throw new InvalidArgumentException('ApprovePaymentAction sólo aplica a pagos automáticos (Stripe, Binance).');
        }

        // Idempotencia: si el pago ya está paid, devolvemos el estado actual sin reprocesar.
        if ($payment->status === Payment::STATUS_PAID) {
            return [
                'already_processed' => true,
                'payment'           => $payment->refresh(),
                'order'             => $order->refresh(),
                'license'           => $order->user?->activeLicense,
            ];
        }

        if ($order->plan->code !== Plan::LIFETIME_KEY) {
            throw new InvalidArgumentException('ApprovePaymentAction sólo aplica a órdenes del plan lifetime.');
        }

        return DB::transaction(function () use ($payment, $order, $gatewayPayload) {
            $user = $order->user;

            // 1) Marcar el pago como paid.
            $payment->update([
                'status'          => Payment::STATUS_PAID,
                'gateway_payload' => array_merge((array) $payment->gateway_payload, $gatewayPayload),
            ]);

            // 2) Marcar la orden como paid.
            $order->update([
                'status'  => Order::STATUS_PAID,
                'paid_at' => now(),
            ]);

            // 3) Emitir (o devolver existente) la licencia lifetime.
            /** @var IssueLifetimeLicenseAction $issuer */
            $issuer = app(IssueLifetimeLicenseAction::class);
            try {
                $license = $issuer->execute($user);
            } catch (\App\Domain\Exceptions\LicenseException $e) {
                // Ya tenía lifetime — la devolvemos sin error.
                $license = $user->activeLicense;
            }

            // 4) Registrar transacción contable.
            \App\Models\Transaction::create([
                'payment_id'   => $payment->id,
                'user_id'      => $user->id,
                'type'         => \App\Models\Transaction::TYPE_CHARGE,
                'amount_cents' => $payment->amount_cents,
                'currency'     => $payment->currency,
                'gateway'      => $payment->gateway,
                'gateway_tx_id'=> $payment->gateway_payload['payment_intent']
                    ?? $payment->gateway_payload['prepay_id']
                    ?? null,
            ]);

            // 5) Audit log.
            AuditLog::create([
                'actor_id'    => null, // Sistema (sin usuario)
                'action'      => 'payment.approved.' . $payment->gateway,
                'target_type' => Payment::class,
                'target_id'   => $payment->id,
                'after'       => [
                    'order_id'  => $order->id,
                    'license_id'=> $license?->id,
                    'amount_cents' => $payment->amount_cents,
                ],
                'ip'          => request()?->ip(),
                'created_at'  => now(),
            ]);

            // 6) Notificar al usuario (1 solo email combinado).
            if ($license) {
                $user->notify(new PaymentApprovedNotification($payment, $order, $license));

                // 7) Iniciar ciclo de onboarding: crear progreso + enviar D+0 inmediato.
                \App\Models\OnboardingProgress::firstOrCreate(
                    ['user_id' => $user->id, 'license_id' => $license->id],
                    ['d0_sent_at' => now()],
                );
                $progress = \App\Models\OnboardingProgress::where('user_id', $user->id)
                    ->where('license_id', $license->id)
                    ->first();
                if ($progress && $progress->d0_sent_at === null) {
                    $progress->markD0Sent();
                }
                $user->notify(new \App\Notifications\OnboardingD0Notification($user, $license));
            }

            // 8) Tracking server-side: payment_succeeded.
            app(\App\Actions\Tracking\ServerSideTracker::class)->track(
                eventName: 'payment_succeeded',
                properties: [
                    'gateway'     => $payment->gateway,
                    'plan_code'   => $order->plan->code,
                    'amount_cents' => $payment->amount_cents,
                    'order_id'    => $order->id,
                    'cohort_week' => \App\Actions\Tracking\ServerSideTracker::cohortWeek(),
                ],
                userId: $user->id,
            );

            return [
                'already_processed' => false,
                'payment'           => $payment,
                'order'             => $order,
                'license'           => $license,
            ];
        });
    }
}