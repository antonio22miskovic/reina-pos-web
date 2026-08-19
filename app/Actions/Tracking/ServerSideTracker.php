<?php

namespace App\Actions\Tracking;

use App\Models\TrackingEvent;
use Illuminate\Support\Carbon;

/**
 * Registra eventos de tracking del funnel desde el server-side.
 *
 * Eventos clave:
 *  - `register_started` / `register_completed`
 *  - `login_completed`
 *  - `trial_issued`
 *  - `pricing_viewed`
 *  - `plan_selected`
 *  - `payment_initiated` / `payment_succeeded` / `payment_failed` / `payment_rejected`
 *
 * Si no hay usuario autenticado, se persiste con `anonymous_id` (cookie
 * persistente en el cliente). Esto permite atribuir el evento a un
 * visitante aunque no se haya logueado.
 */
class ServerSideTracker
{
    public function track(string $eventName, array $properties = [], ?int $userId = null, ?string $anonymousId = null, ?string $url = null): TrackingEvent
    {
        return TrackingEvent::create([
            'user_id'      => $userId,
            'anonymous_id' => $anonymousId,
            'event_name'   => $eventName,
            'properties'   => $properties,
            'url'          => $url ?? request()?->fullUrl(),
            'created_at'   => Carbon::now(),
        ]);
    }

    /**
     * Devuelve el cohort_week (lunes de la semana actual) como string Y-m-d.
     */
    public static function cohortWeek(?Carbon $when = null): string
    {
        return ($when ?? Carbon::now())->startOfWeek()->toDateString();
    }
}