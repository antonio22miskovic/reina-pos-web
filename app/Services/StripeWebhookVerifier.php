<?php

namespace App\Services;

use RuntimeException;

/**
 * Verificador de firmas para webhooks de Stripe.
 *
 * Implementa la lógica de "Manual verification" descrita por Stripe:
 * https://stripe.com/docs/webhooks#verify-official-libraries
 *
 *  - Cabecera esperada: `Stripe-Signature: t=…,v1=…,v1=…`
 *  - Calculamos HMAC-SHA256 del signed payload `t.payload` usando el `webhook_secret`.
 *  - Si la firma recibida (v1) coincide con la calculada en ±5min de tolerancia, OK.
 */
class StripeWebhookVerifier
{
    private const TOLERANCE_SECONDS = 300; // 5 minutos (igual que Stripe)

    public function __construct(
        private ?string $webhookSecret = null,
    ) {
        $this->webhookSecret = $this->webhookSecret ?? (string) config('reina.gateways.stripe.webhook_secret', '');
    }

    /**
     * Verifica la firma de un webhook de Stripe.
     *
     * @param string $payload     Contenido crudo del body del request.
     * @param string $signatureHeader  Valor completo de la cabecera `Stripe-Signature`.
     * @return bool  true si la firma es válida y reciente.
     */
    public function verify(string $payload, string $signatureHeader): bool
    {
        if ($this->webhookSecret === '') {
            return false;
        }

        $parts = $this->parseSignatureHeader($signatureHeader);
        if (!isset($parts['t']) || empty($parts['v1'])) {
            return false;
        }

        $timestamp = (int) $parts['t'];
        if (abs(time() - $timestamp) > self::TOLERANCE_SECONDS) {
            return false; // replay attack / clock skew fuera de ventana
        }

        $signedPayload = $timestamp . '.' . $payload;
        $expected = hash_hmac('sha256', $signedPayload, $this->webhookSecret);

        $candidates = is_array($parts['v1']) ? $parts['v1'] : [$parts['v1']];
        foreach ($candidates as $candidate) {
            if (hash_equals($expected, $candidate)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Parsea la cabecera `Stripe-Signature` en un array asociativo.
     * Soporta múltiples campos v1 (separados por coma).
     */
    private function parseSignatureHeader(string $header): array
    {
        $result = [];
        foreach (explode(',', $header) as $pair) {
            $kv = explode('=', trim($pair), 2);
            if (count($kv) !== 2) continue;
            [$k, $v] = $kv;
            if ($k === 'v1') {
                $result['v1'] = ($result['v1'] ?? []) === null ? [$v] : array_merge((array) ($result['v1'] ?? []), [$v]);
                // Si todavía no existe, inicializa como array.
                if (!isset($result['v1']) || !is_array($result['v1'])) {
                    $result['v1'] = [$v];
                }
            } else {
                $result[$k] = $v;
            }
        }
        return $result;
    }
}