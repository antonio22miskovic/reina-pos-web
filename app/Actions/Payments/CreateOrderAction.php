<?php

namespace App\Actions\Payments;

use App\Domain\Exceptions\OrderException;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Crea una `Order` en estado `pending` lista para que se le asigne un `Payment`.
 *
 * Reglas:
 *  - El plan debe existir y estar activo.
 *  - `amount_cents` debe ser > 0.
 *  - `currency` debe coincidir con la del plan.
 *  - Si llega `idempotency_key` y ya existe una `Order` con esa misma key
 *    para el mismo usuario, devuelve la existente sin duplicar.
 */
class CreateOrderAction
{
    public function execute(User $user, string $planCode, ?string $idempotencyKey = null): Order
    {
        $plan = Plan::where('code', $planCode)->where('active', true)->first();
        if (!$plan) {
            throw OrderException::planNotFound($planCode);
        }

        // Idempotencia: si la key ya existe para este usuario, devolvemos la misma Order.
        if ($idempotencyKey) {
            $existing = Order::where('user_id', $user->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        if ($plan->price_cents <= 0) {
            throw OrderException::amountInvalid($plan->price_cents);
        }

        return DB::transaction(function () use ($user, $plan, $idempotencyKey) {
            return Order::create([
                'user_id'         => $user->id,
                'plan_id'         => $plan->id,
                'amount_cents'    => $plan->price_cents,
                'currency'        => $plan->currency,
                'status'          => Order::STATUS_PENDING,
                'idempotency_key' => $idempotencyKey,
            ]);
        });
    }
}