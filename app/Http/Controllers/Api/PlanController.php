<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Catálogo público de planes comercializables.
 */
class PlanController extends Controller
{
    use ApiResponseTrait;

    /**
     * GET /api/plans
     * Devuelve los planes activos ordenados por precio ascendente.
     */
    public function index(Request $request): JsonResponse
    {
        $plans = Plan::where('active', true)
            ->orderBy('price_cents')
            ->get(['id', 'code', 'name', 'price_cents', 'currency', 'duration_days']);

        return $this->success(
            data: $plans->map(fn (Plan $p) => [
                'id'            => $p->id,
                'code'          => $p->code,
                'name'          => $p->name,
                'price_cents'   => $p->price_cents,
                'currency'      => $p->currency,
                'duration_days' => $p->duration_days,
                'is_lifetime'   => $p->duration_days === null,
            ])->values(),
            message: 'OK',
        );
    }

    /**
     * GET /api/plans/{code}
     * Devuelve un plan específico por código (trial, lifetime, etc).
     */
    public function show(string $code): JsonResponse
    {
        $plan = Plan::where('code', $code)->where('active', true)->first();

        if (!$plan) {
            return $this->error(
                message: 'Plan no encontrado.',
                code: 404,
                errors: ['code' => ['Plan no encontrado o inactivo.']],
            );
        }

        return $this->success([
            'id'            => $plan->id,
            'code'          => $plan->code,
            'name'          => $plan->name,
            'price_cents'   => $plan->price_cents,
            'currency'      => $plan->currency,
            'duration_days' => $plan->duration_days,
            'is_lifetime'   => $plan->duration_days === null,
        ]);
    }
}