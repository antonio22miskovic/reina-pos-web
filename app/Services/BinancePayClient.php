<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente HTTP propio para Binance Pay.
 *
 * No existe SDK oficial de Binance para PHP, así que envolvemos la API
 * REST con autenticación HMAC-SHA512 según la documentación de Binance Pay.
 *
 * Referencia:
 *  - https://developers.binance.com/docs/binance-pay/api-reference
 *
 * Modos de operación (controlados por `reina.payments.live`):
 *  - live=true  → llama a https://bpay-webapi.binance.com con claves reales.
 *  - live=false → NO hace HTTP. Devuelve checkout_url y order_id deterministas
 *    para tests / dev local.
 */
class BinancePayClient
{
    private const BASE_URL = 'https://bpay-webapi.binance.com';
    private const ENDPOINT_CREATE_ORDER = '/binancepay/openapi/v2/order';

    private bool $live;
    private string $apiKey;
    private string $apiSecret;
    private string $merchantId;

    public function __construct()
    {
        $this->live       = (bool) config('reina.payments.live', false);
        $this->apiKey     = (string) config('reina.gateways.binance.api_key', '');
        $this->apiSecret  = (string) config('reina.gateways.binance.api_secret', '');
        $this->merchantId = (string) config('reina.gateways.binance.merchant_id', '');
    }

    /**
     * Crea una orden de pago en Binance Pay.
     *
     * @param array{
     *   merchant_trade_no: string,
     *   total_fee: int|float|string,
     *   currency: string,
     *   product_name: string,
     *   goods_details?: string,
     *   return_url?: string,
     *   cancel_url?: string,
     * } $params
     *
     * @return array{
     *   prepay_id: string,
     *   order_id: string,
     *   checkout_url: string,
     *   expire_time: int,
     * }
     *
     * @throws RuntimeException cuando falta configuración o Binance devuelve error.
     */
    public function createOrder(array $params): array
    {
        if (!$this->live) {
            return $this->mockCreateOrder($params);
        }

        if ($this->apiKey === '' || $this->apiSecret === '' || $this->merchantId === '') {
            throw new RuntimeException('Binance Pay no está configurado. Faltan BINANCE_PAY_KEY/SECRET/MERCHANT_ID.');
        }

        $payload = [
            'env' => [
                'terminalType' => 'WEB',
            ],
            'merchantTradeNo' => $params['merchant_trade_no'],
            'totalFee'        => (string) $params['total_fee'],
            'currency'        => $params['currency'],
            'productName'     => $params['product_name'],
            'goodsDetails'    => $params['goods_details'] ?? $params['product_name'],
            'returnUrl'       => $params['return_url'] ?? null,
            'cancelUrl'       => $params['cancel_url'] ?? null,
            'webhookUrl'      => $params['webhook_url'] ?? null,
        ];

        $timestamp = (int) (microtime(true) * 1000);
        $nonce     = bin2hex(random_bytes(16));
        $body      = json_encode($payload, JSON_UNESCAPED_SLASHES);

        $signature = $this->sign($timestamp, $nonce, $body);

        $response = $this->http()
            ->withHeaders([
                'BinancePay-Timestamp'  => (string) $timestamp,
                'BinancePay-Nonce'      => $nonce,
                'BinancePay-Certificate-Signature' => $signature,
                'Content-Type'          => 'application/json',
            ])
            ->post(self::BASE_URL . self::ENDPOINT_CREATE_ORDER, $payload);

        if ($response->failed()) {
            throw new RuntimeException('Binance Pay rechazó la orden: ' . $response->body());
        }

        $data = $response->json('data');

        if (!is_array($data) || !isset($data['prepayId'])) {
            throw new RuntimeException('Respuesta inesperada de Binance Pay: ' . $response->body());
        }

        return [
            'prepay_id'    => $data['prepayId'],
            'order_id'     => $data['prepayId'],
            'checkout_url' => $data['checkoutUrl'] ?? '',
            'expire_time'  => (int) ($data['expireTime'] ?? 0),
        ];
    }

    /**
     * Verifica la firma HMAC-SHA512 de un webhook entrante.
     *
     * @param string $timestamp
     * @param string $nonce
     * @param string $body   JSON crudo del request
     * @param string $signature  header BinancePay-Certificate-Signature
     */
    public function verifyWebhookSignature(string $timestamp, string $nonce, string $body, string $signature): bool
    {
        if ($this->apiSecret === '') {
            return false;
        }
        $expected = $this->sign((int) $timestamp, $nonce, $body);
        return hash_equals($expected, $signature);
    }

    /**
     * Firma HMAC-SHA512 según el algoritmo de Binance Pay.
     */
    private function sign(int $timestamp, string $nonce, string $body): string
    {
        $payload = $timestamp . "\n" . $nonce . "\n" . $body . "\n";
        return hash_hmac('sha512', $payload, $this->apiSecret);
    }

    private function http(): PendingRequest
    {
        return Http::withHeaders([
            'BinancePay-Api-Key' => $this->apiKey,
            'BinancePay-Merchant-Id' => $this->merchantId,
        ])->timeout(15);
    }

    /**
     * Modo dev/test: respuesta determinista sin tocar la red.
     */
    private function mockCreateOrder(array $params): array
    {
        $prepayId = 'MOCK-BINANCE-' . strtoupper(bin2hex(random_bytes(8)));

        return [
            'prepay_id'    => $prepayId,
            'order_id'     => $params['merchant_trade_no'],
            'checkout_url' => 'https://pay.binance.com/checkout/mock/' . $prepayId,
            'expire_time'  => time() + 900, // 15 min
        ];
    }
}