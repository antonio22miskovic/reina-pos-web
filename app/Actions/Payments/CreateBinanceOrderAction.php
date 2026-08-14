<?php

namespace App\Actions\Payments;

use App\Domain\Exceptions\OrderException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\BinancePayClient;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Crea una orden en Binance Pay para que el usuario pague su `Order` desde
 * la app de Binance o el checkout web.
 *
 * Delega la llamada HTTP a `BinancePayClient`, que mockea en dev/test.
 * Persiste el `prepay_id` y `checkout_url` en `payments.gateway_payload`.
 */
class CreateBinanceOrderAction
{
    public function __construct(private BinancePayClient $client) {}

    public function execute(Order $order, string $returnUrl, string $cancelUrl): array
    {
        if ($order->amount_cents <= 0) {
            throw OrderException::amountInvalid($order->amount_cents);
        }

        $merchantTradeNo = 'reina-order-' . $order->id . '-' . substr(md5((string) $order->id), 0, 8);

        $result = $this->client->createOrder([
            'merchant_trade_no' => $merchantTradeNo,
            'total_fee'         => number_format($order->amount_cents / 100, 2, '.', ''),
            'currency'          => $order->currency,
            'product_name'      => $order->plan->name,
            'goods_details'     => 'Licencia Reina POS — ' . $order->plan->name,
            'return_url'        => $returnUrl,
            'cancel_url'        => $cancelUrl,
        ]);

        return DB::transaction(function () use ($order, $result, $merchantTradeNo) {
            $payment = Payment::updateOrCreate(
                ['order_id' => $order->id, 'gateway' => Payment::GATEWAY_BINANCE],
                [
                    'status'          => Payment::STATUS_PENDING,
                    'amount_cents'    => $order->amount_cents,
                    'currency'        => $order->currency,
                    'gateway_payload' => [
                        'prepay_id'         => $result['prepay_id'],
                        'binance_order_id'  => $result['order_id'],
                        'checkout_url'      => $result['checkout_url'],
                        'expire_time'       => $result['expire_time'],
                        'merchant_trade_no' => $merchantTradeNo,
                    ],
                ]
            );

            return [
                'payment'      => $payment,
                'checkout_url' => $result['checkout_url'],
                'prepay_id'    => $result['prepay_id'],
            ];
        });
    }
}