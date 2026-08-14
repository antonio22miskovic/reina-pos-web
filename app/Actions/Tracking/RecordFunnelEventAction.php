<?php

namespace App\Actions\Tracking;

use App\Models\TrackingEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Persiste un evento del funnel de conversión en `tracking_events`.
 *
 * Reglas:
 *  - Idempotente por `(anonymous_id, event_name, url, created_at_minute)` cuando se omite `event_id`.
 *  - Si llega `event_id` (UUID v4) y ya existe un evento igual, no se duplica.
 *  - Sin auth: la landing es pública, el tracking debe poder escribirse desde el SSR.
 */
class RecordFunnelEventAction
{
    public function execute(array $payload): TrackingEvent
    {
        $eventName = trim((string) ($payload['event_name'] ?? ''));
        if ($eventName === '' || strlen($eventName) > 64) {
            throw new \InvalidArgumentException('event_name es obligatorio y debe tener hasta 64 caracteres.');
        }

        return DB::transaction(function () use ($payload, $eventName) {
            // Idempotencia opcional por event_id enviado desde el cliente.
            $eventId = $payload['event_id'] ?? null;
            if ($eventId) {
                $existing = TrackingEvent::where('properties->client_event_id', $eventId)->first();
                if ($existing) {
                    return $existing;
                }
            } else {
                // Idempotencia automática: misma (anonymous, event, url) en el mismo minuto = 1 fila.
                $minute = Carbon::now()->startOfMinute();
                $existing = TrackingEvent::where('anonymous_id', $payload['anonymous_id'] ?? null)
                    ->where('event_name', $eventName)
                    ->where('url', $payload['url'] ?? null)
                    ->where('created_at', '>=', $minute)
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }

            return TrackingEvent::create([
                'user_id'      => $payload['user_id'] ?? null,
                'anonymous_id' => $payload['anonymous_id'] ?? null,
                'event_name'   => $eventName,
                'properties'   => array_merge(
                    $payload['properties'] ?? [],
                    $eventId ? ['client_event_id' => $eventId] : []
                ),
                'url'      => $payload['url'] ?? null,
                'referrer' => $payload['referrer'] ?? null,
                'created_at' => now(),
            ]);
        });
    }
}