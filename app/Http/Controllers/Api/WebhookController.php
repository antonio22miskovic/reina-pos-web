<?php

namespace App\Http\Controllers\Api;

use App\Actions\Payments\ApprovePaymentAction;
use App\Domain\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\WebhookEvent;
use App\Services\BinancePayClient;
use App\Services\StripeWebhookVerifier;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Endpoints públicos (sin auth) para webhooks de Stripe y Binance.
 *
 * Cada request:
 *  1. Verifica firma (Stripe-Signature / HMAC-SHA512 Binance).
 *  2. Persiste el evento (idempotencia por (gateway, event_id)).
 *  3. Despacha el handler correspondiente.
 *  4. Devuelve 200 aunque el evento sea duplicado o no soportado (idempotencia).
 */
class WebhookController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly StripeWebhookVerifier $stripeVerifier,
        private readonly BinancePayClient $binanceClient,
        private readonly ApprovePaymentAction $approvePayment,
    ) {}

    /**
     * POST /api/webhooks/stripe
     */
    public function stripe(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signatureHeader = $request->header('Stripe-Signature', '');

        if (!$this->stripeVerifier->verify($payload, $signatureHeader)) {
            Log::warning('Stripe webhook: firma inválida', ['ip' => $request->ip()]);
            return $this->error(
                message: 'Firma inválida.',
                code: 401,
                errors: ['signature' => ['firma inválida o expirada']],
            );
        }

        $event = json_decode($payload, true);
        $eventId = $event['id'] ?? null;
        $eventType = $event['type'] ?? 'unknown';

        if (!$eventId) {
            return $this->error(message: 'Evento sin id.', code: 400);
        }

        // Idempotencia: si ya registramos este event.id, devolvemos 200 silencioso.
        $webhookEvent = WebhookEvent::firstOrCreate(
            ['gateway' => Payment::GATEWAY_STRIPE, 'event_id' => $eventId],
            ['payload' => $event, 'result' => 'received']
        );

        if ($webhookEvent->wasRecentlyCreated === false) {
            return $this->success(message: 'Evento duplicado, ignorado.');
        }

        // Manejar tipos de evento soportados.
        try {
            if ($eventType === 'checkout.session.completed') {
                $this->handleStripeCheckoutCompleted($event['data']['object'] ?? []);
                $webhookEvent->update(['result' => 'processed', 'processed_at' => now()]);
                return $this->success(message: 'Evento procesado.');
            }

            // Otros tipos no soportados → 200 silencioso (Stripe reintenta si devolvemos error).
            $webhookEvent->update(['result' => 'ignored', 'processed_at' => now()]);
            return $this->success(message: 'Tipo de evento ignorado: ' . $eventType);
        } catch (OrderException $e) {
            $webhookEvent->update(['result' => $this->truncate('rejected: ' . $e->getMessage()), 'processed_at' => now()]);
            return $this->error(message: 'Rechazado: ' . $e->getMessage(), code: 422);
        } catch (\Throwable $e) {
            $webhookEvent->update(['result' => $this->truncate('error: ' . $e->getMessage()), 'processed_at' => now()]);
            Log::error('Stripe webhook error', ['event_id' => $eventId, 'error' => $e->getMessage()]);
            return $this->error(message: 'Error interno.', code: 500);
        }
    }

    /**
     * POST /api/webhooks/binance
     */
    public function binance(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $timestamp = $request->header('BinancePay-Timestamp', '');
        $nonce = $request->header('BinancePay-Nonce', '');
        $signature = $request->header('BinancePay-Certificate-Signature', '');

        // Primero: ventana de tiempo (replay-attack protection). Aplica incluso si la firma es válida.
        $ts = (int) $timestamp;
        if (!$ts || abs(time() - ($ts / 1000)) > 300) {
            Log::warning('Binance webhook: timestamp fuera de ventana', ['ts' => $timestamp, 'ip' => $request->ip()]);
            return $this->error(message: 'Timestamp fuera de ventana.', code: 401);
        }

        if (!$this->binanceClient->verifyWebhookSignature($timestamp, $nonce, $payload, $signature)) {
            Log::warning('Binance webhook: firma inválida', ['ip' => $request->ip()]);
            return $this->error(message: 'Firma inválida.', code: 401);
        }

        $event = json_decode($payload, true);
        $eventId = $event['bizId'] ?? $event['bizStatus'] ?? null; // Binance uses bizId
        $eventType = $event['bizStatus'] ?? 'unknown';

        if (!$eventId) {
            return $this->error(message: 'Evento sin id.', code: 400);
        }

        $webhookEvent = WebhookEvent::firstOrCreate(
            ['gateway' => Payment::GATEWAY_BINANCE, 'event_id' => (string) $eventId],
            ['payload' => $event, 'result' => 'received']
        );

        if ($webhookEvent->wasRecentlyCreated === false) {
            return $this->success(message: 'Evento duplicado, ignorado.');
        }

        try {
            if ($eventType === 'PAY_SUCCESS') {
                $this->handleBinancePaySuccess($event['data'] ?? []);
                $webhookEvent->update(['result' => 'processed', 'processed_at' => now()]);
                return $this->success(message: 'Evento procesado.');
            }

            $webhookEvent->update(['result' => 'ignored', 'processed_at' => now()]);
            return $this->success(message: 'Tipo de evento ignorado: ' . $eventType);
        } catch (OrderException $e) {
            $webhookEvent->update(['result' => $this->truncate('rejected: ' . $e->getMessage()), 'processed_at' => now()]);
            return $this->error(message: 'Rechazado: ' . $e->getMessage(), code: 422);
        } catch (\Throwable $e) {
            $webhookEvent->update(['result' => $this->truncate('error: ' . $e->getMessage()), 'processed_at' => now()]);
            Log::error('Binance webhook error', ['event_id' => $eventId, 'error' => $e->getMessage()]);
            return $this->error(message: 'Error interno.', code: 500);
        }
    }

    /**
     * Trunca a 32 chars (límite de la columna `result` en `webhook_events`).
     */
    private function truncate(string $value): string
    {
        return mb_substr($value, 0, 32);
    }

    /**
     * Maneja `checkout.session.completed` de Stripe.
     */
    private function handleStripeCheckoutCompleted(array $session): void
    {
        $sessionId = $session['id'] ?? null;
        $clientRef = $session['client_reference_id'] ?? null;

        if (!$sessionId || !$clientRef) {
            throw new \RuntimeException('Stripe checkout.session.completed sin session.id o client_reference_id.');
        }

        // Buscar el Payment persistido al crear el checkout (Fase 3) por session_id.
        $payment = Payment::where('gateway', Payment::GATEWAY_STRIPE)
            ->whereJsonContains('gateway_payload->session_id', $sessionId)
            ->first();

        if (!$payment) {
            throw new \RuntimeException('No se encontró el Payment para session_id=' . $sessionId);
        }

        $this->approvePayment->execute($payment, [
            'stripe_event_id'  => $sessionId,
            'payment_intent'   => $session['payment_intent'] ?? null,
            'customer'         => $session['customer'] ?? null,
            'amount_total'     => $session['amount_total'] ?? null,
            'currency'         => $session['currency'] ?? null,
        ]);
    }

    /**
     * Maneja `PAY_SUCCESS` de Binance.
     */
    private function handleBinancePaySuccess(array $data): void
    {
        $prepayId = $data['prepayId'] ?? null;
        if (!$prepayId) {
            throw new \RuntimeException('Binance PAY_SUCCESS sin prepayId.');
        }

        $payment = Payment::where('gateway', Payment::GATEWAY_BINANCE)
            ->whereJsonContains('gateway_payload->prepay_id', $prepayId)
            ->first();

        if (!$payment) {
            throw new \RuntimeException('No se encontró el Payment para prepay_id=' . $prepayId);
        }

        $this->approvePayment->execute($payment, [
            'binance_prepay_id' => $prepayId,
            'binance_trade_no'  => $data['merchantTradeNo'] ?? null,
            'binance_tx_id'     => $data['transactionId'] ?? null,
        ]);
    }
}