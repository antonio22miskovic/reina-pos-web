<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Guard que verifica que TODOS los controllers de la app resuelven sin excepción.
 *
 * Esto detecta temprano problemas como:
 *  - Autoloader que no encuentra una clase (cache stale).
 *  - Dependencias faltantes en un constructor.
 *  - Errores tipográficos en rutas que referencian controllers inexistentes.
 *
 * Si este test falla, casi seguro hay un problema en producción también.
 */
it('todos los controllers de la app resuelven sin excepción', function () {
    $controllers = [
        \App\Http\Controllers\Controller::class,
        \App\Http\Controllers\Api\AuthController::class,
        \App\Http\Controllers\Api\DownloadController::class,
        \App\Http\Controllers\Api\LicenseController::class,
        \App\Http\Controllers\Api\OnboardingController::class,
        \App\Http\Controllers\Api\OrderController::class,
        \App\Http\Controllers\Api\PaymentController::class,
        \App\Http\Controllers\Api\PlanController::class,
        \App\Http\Controllers\Api\TrackingController::class,
        \App\Http\Controllers\Api\WebhookController::class,
        \App\Http\Controllers\Admin\TransactionCsvController::class,
        \App\Http\Controllers\Public\ConfigController::class,
    ];

    foreach ($controllers as $controller) {
        $instance = app($controller);
        expect($instance)->toBeInstanceOf($controller);
    }
});