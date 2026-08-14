<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints para que el usuario consulte su licencia activa.
 */
class LicenseController extends Controller
{
    use ApiResponseTrait;

    /**
     * GET /api/me/license
     * Devuelve la licencia activa del usuario autenticado o null si no tiene.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $license = $user->activeLicense;

        if (!$license) {
            return $this->success(data: null, message: 'Sin licencia activa.');
        }

        return $this->success([
            'key'        => $license->key,
            'status'     => $license->status,
            'plan_code'  => $license->plan->code,
            'plan_name'  => $license->plan->name,
            'issued_at'  => $license->issued_at?->toIso8601String(),
            'expires_at' => $license->expires_at?->toIso8601String(),
            'is_lifetime' => $license->status === License::STATUS_LIFETIME,
            'is_usable'   => $license->isUsable(),
            'days_remaining' => $license->expires_at ? max(0, (int) now()->diffInDays($license->expires_at, false)) : null,
        ], message: 'OK');
    }
}