<?php

namespace App\Http\Controllers\Api;

use App\Actions\Payments\CreateBinanceOrderAction;
use App\Actions\Payments\CreateStripeCheckoutAction;
use App\Actions\Payments\SubmitManualPaymentAction;
use App\Domain\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints de pago para una `Order` existente.
 */
class PaymentController extends Controller
{
    use ApiResponseTrait;

    /**
     * POST /api/payments/stripe
     *
     * Crea una sesión de Stripe Checkout y devuelve `checkout_url`.
     */
    public function stripe(Request $request, CreateStripeCheckoutAction $action): JsonResponse
    {
        $data = $request->validate([
            'order_id' => 'required|integer',
        ]);

        $order = Order::where('user_id', $request->user()->id)->find($data['order_id']);
        if (!$order) {
            return $this->error(message: 'Orden no encontrada.', code: 404);
        }

        try {
            $result = $action->execute(
                $order,
                $this->successUrl($request),
                $this->cancelUrl($request),
            );
        } catch (OrderException $e) {
            return $this->error(message: $e->getMessage(), code: 422);
        } catch (\RuntimeException $e) {
            return $this->error(message: $e->getMessage(), code: 503, errors: ['stripe' => [$e->getMessage()]]);
        }

        return $this->success([
            'payment_id'   => $result['payment']->id,
            'checkout_url' => $result['checkout_url'],
            'session_id'   => $result['session_id'],
        ], message: 'Sesión de Stripe creada.');
    }

    /**
     * POST /api/payments/binance
     */
    public function binance(Request $request, CreateBinanceOrderAction $action): JsonResponse
    {
        $data = $request->validate([
            'order_id' => 'required|integer',
        ]);

        $order = Order::where('user_id', $request->user()->id)->find($data['order_id']);
        if (!$order) {
            return $this->error(message: 'Orden no encontrada.', code: 404);
        }

        try {
            $result = $action->execute($order, $this->successUrl($request), $this->cancelUrl($request));
        } catch (OrderException $e) {
            return $this->error(message: $e->getMessage(), code: 422);
        } catch (\RuntimeException $e) {
            return $this->error(message: $e->getMessage(), code: 503, errors: ['binance' => [$e->getMessage()]]);
        }

        return $this->success([
            'payment_id'   => $result['payment']->id,
            'checkout_url' => $result['checkout_url'],
            'prepay_id'    => $result['prepay_id'],
        ], message: 'Orden de Binance creada.');
    }

    /**
     * POST /api/payments/manual
     *
     * Body:
     *   {
     *     "order_id": 1,
     *     "gateway": "pago_movil" | "zelle",
     *     "reference": "REF-001",
     *     "sender_email": "cliente@example.com",  // obligatorio para zelle
     *     "sender_phone": "+584141234567",         // opcional, recomendado para pago_movil
     *     "amount_cents": 14900
     *   }
     */
    public function manual(Request $request, SubmitManualPaymentAction $action): JsonResponse
    {
        $data = $request->validate([
            'order_id'     => 'required|integer',
            'gateway'      => 'required|in:pago_movil,zelle',
            'reference'    => 'required|string|max:64',
            'sender_email' => 'nullable|email|max:160',
            'sender_phone' => 'nullable|string|max:32',
            'amount_cents' => 'required|integer|min:1',
        ]);

        $order = Order::where('user_id', $request->user()->id)->find($data['order_id']);
        if (!$order) {
            return $this->error(message: 'Orden no encontrada.', code: 404);
        }

        try {
            $payment = $action->execute($order, $data);
        } catch (OrderException $e) {
            return $this->error(message: $e->getMessage(), code: 422);
        } catch (\InvalidArgumentException $e) {
            return $this->error(message: $e->getMessage(), code: 422);
        }

        return $this->success([
            'payment_id' => $payment->id,
            'status'     => $payment->status,
            'gateway'    => $payment->gateway,
            'reference'  => $payment->reference,
            'expires_at' => $payment->expires_at?->toIso8601String(),
        ], message: 'Pago enviado. Lo revisaremos en menos de 24 horas.', code: 201);
    }

    private function successUrl(Request $request): string
    {
        return rtrim(config('app.url'), '/') . '/billing/gracias?order={ORDER_ID}';
    }

    private function cancelUrl(Request $request): string
    {
        return rtrim(config('app.url'), '/') . '/billing/upgrade?cancelled=1';
    }
}