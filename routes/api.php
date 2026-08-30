<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LicenseController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Public\ConfigController;
use Illuminate\Support\Facades\Route;

/*
| Rutas API de Reina POS.
| Prefijo: /api (definido por RouteServiceProvider).
*/

// === Tracking público (landing) ===
Route::post('/tracking/events', [TrackingController::class, 'store'])
    ->name('tracking.events.store');

// === Descarga del instalador (público, validada por token) ===
Route::get('/download/{token}', [\App\Http\Controllers\Api\DownloadController::class, 'show'])
    ->name('download.show');

// === Config pública (sin auth) ===
Route::prefix('public')->name('public.')->group(function () {
    Route::get('/config',              [ConfigController::class, 'index'])->name('config');
    Route::get('/bank-instructions',   [ConfigController::class, 'bankInstructions'])->name('bank-instructions');
});

// === Catálogo público de planes ===
Route::prefix('plans')->name('plans.')->group(function () {
    Route::get('/',         [PlanController::class, 'index'])->name('index');
    Route::get('/{code}',   [PlanController::class, 'show'])->name('show');
});

// === Autenticación ===
Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login',    [AuthController::class, 'login'])->name('login');
    Route::post('/session-login', [AuthController::class, 'sessionLogin'])
        ->middleware([
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        ])
        ->name('session-login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me',      [AuthController::class, 'me'])->name('me');
    });
});

// === Rutas autenticadas (sin requirement de licencia) ===
Route::middleware('auth:sanctum')->prefix('me')->name('me.')->group(function () {
    Route::get('/license', [LicenseController::class, 'me'])->name('license');
    Route::get('/download-token', [\App\Http\Controllers\Api\OnboardingController::class, 'issueDownloadToken'])
        ->name('download-token.issue');
});

// === Órdenes (requieren auth, NO requieren licencia activa) ===
Route::middleware(['auth:sanctum', 'idempotency'])->prefix('orders')->name('orders.')->group(function () {
    Route::post('/',       [OrderController::class, 'store'])->name('store');
    Route::get('/{id}',    [OrderController::class, 'show'])->name('show');
});

// === Pagos (requieren auth, NO requieren licencia activa — son el camino para obtenerla) ===
Route::middleware('auth:sanctum')->prefix('payments')->name('payments.')->group(function () {
    Route::post('/stripe', [PaymentController::class, 'stripe'])->name('stripe');
    Route::post('/binance', [PaymentController::class, 'binance'])->name('binance');
    Route::post('/manual', [PaymentController::class, 'manual'])->name('manual');
});

// === Webhooks (públicos, sin auth — la seguridad viene de la firma criptográfica) ===
Route::prefix('webhooks')->name('webhooks.')->group(function () {
    Route::post('/stripe',  [WebhookController::class, 'stripe'])->name('stripe');
    Route::post('/binance', [WebhookController::class, 'binance'])->name('binance');
});

// === Rutas autenticadas + con licencia activa ===
// Las rutas que requieren licencia vigente se registran en próximas fases:
//  - /billing/* (upgrade de plan, gestión de pagos)
//  - /downloads/* (magic link al .exe — Fase 7)
// Por ahora dejamos un grupo vacío como placeholder documentado.
Route::middleware(['auth:sanctum', 'license'])->prefix('app')->name('app.')->group(function () {
    // Placeholder — se llena en Fases 3-7.
});