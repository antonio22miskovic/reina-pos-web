<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Marca como `expired` todos los pagos manuales `pending_review` cuyo
 * `expires_at` ya pasó. Si una `Order` no tiene más `Payments` activos
 * y es de tipo `pending`, la marca como `expired` también.
 *
 * Diseñado para correr cada hora vía schedule.
 */
class ExpirePendingPayments extends Command
{
    protected $signature = 'reina:expire-pending-payments';
    protected $description = 'Marca como expired los pagos manuales cuya ventana de 48h venció.';

    public function handle(): int
    {
        $now = Carbon::now();

        $expiredPayments = Payment::where('status', Payment::STATUS_PENDING_REVIEW)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $now)
            ->get();

        $countPayments = 0;
        $countOrders = 0;

        foreach ($expiredPayments as $payment) {
            $payment->update(['status' => Payment::STATUS_EXPIRED]);

            $order = $payment->order;
            if (!$order) continue;

            // Si la order no quedó paid y no tiene más payments pendientes,
            // la marcamos expired también para que el cliente reciba feedback.
            $stillActive = Payment::where('order_id', $order->id)
                ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_PENDING_REVIEW])
                ->exists();

            if (!$stillActive && $order->status === Order::STATUS_PENDING) {
                $order->update(['status' => Order::STATUS_EXPIRED]);
                $countOrders++;
            }

            $countPayments++;
        }

        $this->info("Expirados: {$countPayments} pagos, {$countOrders} órdenes.");
        return self::SUCCESS;
    }
}