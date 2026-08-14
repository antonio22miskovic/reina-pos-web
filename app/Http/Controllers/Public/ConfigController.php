<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints públicos (sin auth) consumidos por la landing y el dashboard.
 * No exponen datos sensibles — solo configuración de marca y datos bancarios
 * que el usuario necesita ver para hacer su pago manual.
 */
class ConfigController extends Controller
{
    use ApiResponseTrait;

    /**
     * GET /api/public/config
     */
    public function index(Request $request): JsonResponse
    {
        return $this->success([
            'brand' => [
                'name'        => config('reina.brand.name'),
                'support_email' => config('reina.brand.support_email'),
            ],
            'payments' => [
                'live' => (bool) config('reina.payments.live'),
            ],
        ]);
    }

    /**
     * GET /api/public/bank-instructions
     * Devuelve los datos bancarios que el usuario ve al pagar manualmente.
     */
    public function bankInstructions(Request $request): JsonResponse
    {
        return $this->success([
            'manual_payments' => [
                'expiration_hours' => (int) config('reina.manual_payments.expiration_hours'),
                'bank_instructions' => [
                    'pago_movil' => [
                        'bank'      => config('reina.manual_payments.bank_instructions.pago_movil.bank'),
                        'phone'     => config('reina.manual_payments.bank_instructions.pago_movil.phone'),
                        'id_number' => config('reina.manual_payments.bank_instructions.pago_movil.id_number'),
                        'holder'    => config('reina.manual_payments.bank_instructions.pago_movil.holder'),
                    ],
                    'zelle' => [
                        'email'  => config('reina.manual_payments.bank_instructions.zelle.email'),
                        'holder' => config('reina.manual_payments.bank_instructions.zelle.holder'),
                    ],
                ],
            ],
        ]);
    }
}