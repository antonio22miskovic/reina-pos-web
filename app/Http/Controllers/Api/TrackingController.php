<?php

namespace App\Http\Controllers\Api;

use App\Actions\Tracking\RecordFunnelEventAction;
use App\Http\Controllers\Controller;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint público para recibir eventos de tracking desde la landing (Nuxt SSR).
 *
 * No requiere auth: la landing es pública y el tracking es anónimo por diseño.
 */
class TrackingController extends Controller
{
    use ApiResponseTrait;

    public function store(Request $request, RecordFunnelEventAction $action): JsonResponse
    {
        $data = $request->validate([
            'event_name'           => 'required|string|max:64',
            'event_id'             => 'nullable|string|max:64',
            'anonymous_id'         => 'nullable|string|max:64',
            'user_id'              => 'nullable|integer',
            'url'                  => 'nullable|string|max:512',
            'referrer'             => 'nullable|string|max:512',
            'properties'           => 'nullable|array',
            'properties.*'         => 'nullable',
        ]);

        $event = $action->execute($data);

        return $this->success(
            data: ['id' => $event->id, 'recorded_at' => $event->created_at?->toIso8601String()],
            message: 'Evento registrado.',
            code: 201
        );
    }
}