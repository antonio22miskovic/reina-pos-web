<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware que cachea la respuesta de un POST por `Idempotency-Key` durante 24h.
 *
 * - Primera petición con la key: procesa normalmente y cachea el body.
 * - Reintentos posteriores con la misma (key, user_id): devuelve la misma respuesta cacheada.
 * - Si no se envía `Idempotency-Key`, no hace nada (el caller debe exigirla en validación).
 */
class IdempotencyKey
{
    private const TTL_SECONDS = 60 * 60 * 24; // 24h
    private const HEADER = 'Idempotency-Key';

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header(self::HEADER);

        if (!$key) {
            return $next($request);
        }

        $userId = $request->user()?->id ?? 'anon';
        $cacheKey = "idem:{$userId}:{$key}";

        $cached = Cache::get($cacheKey);
        if ($cached) {
            return response()->json($cached['body'], $cached['status'])
                ->header('Idempotency-Replayed', 'true');
        }

        /** @var Response $response */
        $response = $next($request);

        if ($response->getStatusCode() < 500) {
            Cache::put($cacheKey, [
                'body'   => json_decode($response->getContent(), true),
                'status' => $response->getStatusCode(),
            ], self::TTL_SECONDS);
        }

        return $response;
    }
}