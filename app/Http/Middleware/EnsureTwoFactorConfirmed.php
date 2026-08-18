<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifica que el admin haya confirmado 2FA en la sesión actual.
 *
 * - Si el usuario requiere 2FA (super_admin/finance) y NO tiene 2FA configurado
 *   → redirige a /admin/2fa/enable.
 * - Si tiene 2FA pero no lo confirmó esta sesión → redirige a /admin/2fa/confirm.
 * - Si todo OK → pasa.
 *
 * El "remember" se controla con el flag `2fa.passed` en la sesión.
 */
class EnsureTwoFactorConfirmed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->guest(route('login'));
        }

        // 1) Si el usuario requiere 2FA pero no lo configuró, forzar setup.
        if ($user->requiresTwoFactor() && !$user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.two-factor.enable');
        }

        // 2) Si tiene 2FA pero no fue confirmado en esta sesión, pedir código.
        if ($user->hasTwoFactorEnabled() && !session('2fa_confirmed_at')) {
            // Si está dentro del "remember" window (configurado en 30 días)
            // ya lo marcamos confirmado.
            return redirect()->route('admin.two-factor.confirm');
        }

        // 3) Si tiene 2FA y ya confirmó → mantener timestamp en sesión.
        if ($user->hasTwoFactorEnabled() && $user->two_factor_confirmed_at) {
            session(['2fa_confirmed_at' => $user->two_factor_confirmed_at->timestamp]);
        }

        return $next($request);
    }
}