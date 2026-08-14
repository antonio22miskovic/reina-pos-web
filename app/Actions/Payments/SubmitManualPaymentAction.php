<?php

namespace App\Actions\Payments;

use App\Domain\Exceptions\OrderException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Registra un pago manual (Pago Móvil o Zelle) sobre una `Order`.
 *
 * Reglas:
 *  - La Order debe estar en `pending` (o `rejected` si el usuario reintenta).
 *  - El gateway debe ser `pago_movil` o `zelle`.
 *  - El monto declarado por el usuario debe coincidir (±0) con el monto de la Order.
 *  - Zelle requiere `sender_email` obligatorio.
 *  - El pago se crea en estado `pending_review` con `expires_at = now + 48h`.
 *    (La expiración automática corre en Fase 5 vía comando scheduled.)
 */
class SubmitManualPaymentAction
{
    public const GATEWAYS = [Payment::GATEWAY_PAGO_MOVIL, Payment::GATEWAY_ZELLE];

    public function execute(Order $order, array $data): Payment
    {
        $gateway = $data['gateway'] ?? '';

        if (!in_array($gateway, self::GATEWAYS, true)) {
            throw OrderException::gatewayUnsupported($gateway);
        }

        if (!in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_REJECTED], true)) {
            throw new InvalidArgumentException("La orden no acepta pagos manuales en estado {$order->status}.");
        }

        $amountCents = (int) ($data['amount_cents'] ?? 0);
        if ($amountCents !== $order->amount_cents) {
            throw new InvalidArgumentException(sprintf(
                'El monto declarado (%d) no coincide con el monto de la orden (%d).',
                $amountCents, $order->amount_cents,
            ));
        }

        $reference = trim((string) ($data['reference'] ?? ''));
        if ($reference === '') {
            throw new InvalidArgumentException('La referencia del pago es obligatoria.');
        }

        $senderEmail = $data['sender_email'] ?? null;
        $senderPhone = $data['sender_phone'] ?? null;

        if ($gateway === Payment::GATEWAY_ZELLE && (empty($senderEmail) || !str_contains((string) $senderEmail, '@'))) {
            throw new InvalidArgumentException('Zelle requiere el email del emisor.');
        }

        $expiresHours = (int) config('reina.manual_payments.expiration_hours', 48);

        return DB::transaction(function () use ($order, $gateway, $reference, $senderEmail, $senderPhone, $amountCents, $expiresHours) {
            $payment = Payment::updateOrCreate(
                ['order_id' => $order->id, 'gateway' => $gateway],
                [
                    'status'       => Payment::STATUS_PENDING_REVIEW,
                    'reference'    => $reference,
                    'sender_email' => $senderEmail,
                    'sender_phone' => $senderPhone,
                    'amount_cents' => $amountCents,
                    'currency'     => $order->currency,
                    'expires_at'   => now()->addHours($expiresHours),
                    'gateway_payload' => [
                        'submitted_at' => now()->toIso8601String(),
                    ],
                ]
            );

            return $payment;
        });
    }
}