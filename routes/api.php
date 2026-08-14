<?php

use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

/*
| Rutas API de Reina POS.
| Prefijo: /api (definido por RouteServiceProvider).
*/

Route::post('/tracking/events', [TrackingController::class, 'store'])
    ->name('tracking.events.store');

// Las rutas autenticadas se agregarán en la Fase 2 (auth + trial).
Route::middleware('auth:sanctum')->get('/user', fn ($request) => $request->user());