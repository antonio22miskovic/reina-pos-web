<?php

namespace App\Http\Controllers\Api;

use App\Actions\Payments\CreateOrderAction;
use App\Domain\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints para crear y consultar `Order`.
 */
class OrderController extends Controller
{
    use ApiResponseTrait;

    /**
     * POST /api/orders
     *
     * Headers:
     *   Idempotency-Key: <uuid> (obligatorio para esta fase)
     *
     * Body:
     *   { "plan_code": "lifetime" }
     */
    public function store(Request $request, CreateOrderAction $action): JsonResponse
    {
        $data = $request->validate([
            'plan_code' => 'required|string|max:32',
        ]);

        $idempotencyKey = $request->header('Idempotency-Key');
        if (!$idempotencyKey) {
            return $this->error(
                message: 'Idempotency-Key es obligatorio para crear órdenes.',
                code: 400,
                errors: ['Idempotency-Key' => ['header requerido']],
            );
        }

        try {
            $order = $action->execute($request->user(), $data['plan_code'], $idempotencyKey);
        } catch (OrderException $e) {
            return $this->error(
                message: $e->getMessage(),
                code: 422,
                errors: ['plan_code' => [$e->getMessage()]],
            );
        }

        return $this->success([
            'id'             => $order->id,
            'plan_code'      => $order->plan->code,
            'plan_name'      => $order->plan->name,
            'amount_cents'   => $order->amount_cents,
            'currency'       => $order->currency,
            'status'         => $order->status,
            'created_at'     => $order->created_at?->toIso8601String(),
        ], message: 'Orden creada.', code: 201);
    }

    /**
     * GET /api/orders/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $order = \App\Models\Order::with('plan', 'payments')
            ->where('user_id', $request->user()->id)
            ->find($id);

        if (!$order) {
            return $this->error(message: 'Orden no encontrada.', code: 404);
        }

        return $this->success([
            'id'             => $order->id,
            'plan_code'      => $order->plan->code,
            'amount_cents'   => $order->amount_cents,
            'currency'       => $order->currency,
            'status'         => $order->status,
            'paid_at'        => $order->paid_at?->toIso8601String(),
            'payments'       => $order->payments->map(fn ($p) => [
                'id'        => $p->id,
                'gateway'   => $p->gateway,
                'status'    => $p->status,
                'amount_cents' => $p->amount_cents,
                'expires_at' => $p->expires_at?->toIso8601String(),
            ])->values(),
        ]);
    }
}