<?php

namespace App\Http\Middleware;

use App\Models\License;
use App\Traits\ApiResponseTrait;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifica que el usuario autenticado tenga una licencia activa y vigente.
 *
 * Aplica después de `auth:sanctum`. Devuelve 403 con `errors.license_required`
 * cuando el usuario no tiene licencia o está expirada/revokada.
 */
class EnsureLicense
{
    use ApiResponseTrait;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $this->error(
                message: 'Autenticación requerida.',
                code: 401,
                errors: ['auth' => ['No autenticado.']],
            );
        }

        /** @var License|null $license */
        $license = $user->activeLicense;

        if (!$license) {
            return $this->error(
                message: 'Necesitás una licencia para acceder.',
                code: 403,
                errors: ['license' => ['license_required']],
            );
        }

        if (!$license->isUsable()) {
            return $this->error(
                message: 'Tu licencia está expirada o revocada.',
                code: 403,
                errors: ['license' => ['license_expired', 'license_expires_at=' . ($license->expires_at?->toIso8601String())]],
            );
        }

        // Adjuntamos la licencia al request para evitar un query extra en el controller.
        $request->attributes->set('license', $license);

        return $next($request);
    }
}