<?php

namespace App\Actions\Payments;

use App\Domain\Exceptions\OrderException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Stripe\Checkout\Session;
use Stripe\Stripe;

/**
 * Crea una sesión de Stripe Checkout para que el usuario pague su `Order`.
 *
 * Cuando `reina.payments.live` es false (dev/CI) NO toca Stripe: devuelve
 * una URL mockeada para que el front pueda probar el flujo.
 *
 * En producción, crea una `Session` de tipo `payment` con `success_url`
 * y `cancel_url`, y persiste el `session_id` y `payment_intent` en
 * `payments.gateway_payload` para que Fase 4 los use en la verificación.
 */
class CreateStripeCheckoutAction
{
    public function execute(Order $order, string $successUrl, string $cancelUrl): array
    {
        if ($order->user_id === null) {
            throw new RuntimeException('La orden no tiene usuario asociado.');
        }
        if ($order->amount_cents <= 0) {
            throw OrderException::amountInvalid($order->amount_cents);
        }

        $live = (bool) config('reina.payments.live', false);

        // Modo mockeado para dev/CI/tests.
        if (!$live) {
            return $this->mockCheckout($order, $successUrl, $cancelUrl);
        }

        $secret = (string) config('reina.gateways.stripe.secret_key');
        if ($secret === '') {
            throw new RuntimeException('STRIPE_SECRET_KEY no está configurado.');
        }
        Stripe::setApiKey($secret);

        $session = Session::create([
            'payment_method_types' => ['card'],
            'mode'                 => 'payment',
            'line_items'           => [[
                'price_data' => [
                    'currency'     => strtolower($order->currency),
                    'unit_amount'  => $order->amount_cents,
                    'product_data' => [
                        'name' => $order->plan->name,
                    ],
                ],
                'quantity' => 1,
            ]],
            'success_url' => $successUrl,
            'cancel_url'  => $cancelUrl,
            'client_reference_id' => (string) $order->id,
            'metadata' => [
                'order_id' => (string) $order->id,
                'user_id'  => (string) $order->user_id,
                'plan_code' => $order->plan->code,
            ],
        ]);

        return DB::transaction(function () use ($order, $session) {
            $payment = Payment::updateOrCreate(
                ['order_id' => $order->id, 'gateway' => Payment::GATEWAY_STRIPE],
                [
                    'status'          => Payment::STATUS_PENDING,
                    'amount_cents'    => $order->amount_cents,
                    'currency'        => $order->currency,
                    'gateway_payload' => [
                        'session_id'      => $session->id,
                        'payment_intent'  => $session->payment_intent,
                        'checkout_url'    => $session->url,
                        'expires_at_unix' => $session->expires_at,
                    ],
                ]
            );

            return [
                'payment'      => $payment,
                'checkout_url' => $session->url,
                'session_id'   => $session->id,
            ];
        });
    }

    private function mockCheckout(Order $order, string $successUrl, string $cancelUrl): array
    {
        $sessionId = 'cs_test_mock_' . Str::random(20);
        $paymentIntentId = 'pi_mock_' . Str::random(20);

        $payment = DB::transaction(function () use ($order, $sessionId, $paymentIntentId) {
            return Payment::updateOrCreate(
                ['order_id' => $order->id, 'gateway' => Payment::GATEWAY_STRIPE],
                [
                    'status'          => Payment::STATUS_PENDING,
                    'amount_cents'    => $order->amount_cents,
                    'currency'        => $order->currency,
                    'gateway_payload' => [
                        'session_id'     => $sessionId,
                        'payment_intent' => $paymentIntentId,
                        'mock'           => true,
                    ],
                ]
            );
        });

        // URL mockeada: el front la reconoce por el prefijo y simula el redirect.
        $mockUrl = 'https://checkout.stripe.com/c/pay/cs_test_mock_' . $sessionId . '?success_url=' . urlencode($successUrl) . '&cancel_url=' . urlencode($cancelUrl);

        return [
            'payment'      => $payment,
            'checkout_url' => $mockUrl,
            'session_id'   => $sessionId,
        ];
    }
}