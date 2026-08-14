<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

/**
 * Trait estandarizado para respuestas JSON en todos los endpoints API.
 *
 * Formato único e inmutable:
 *  - éxito → { success: true,  message, data,    errors: null }
 *  - error → { success: false, message, data: null, errors }
 */
trait ApiResponseTrait
{
    /**
     * Retorna una respuesta exitosa estandarizada.
     */
    protected function success(mixed $data = null, string $message = 'Operation completed successfully', int $code = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
            'errors'  => null,
        ], $code);
    }

    /**
     * Retorna una respuesta de error estandarizada.
     */
    protected function error(string $message = 'An error occurred', int $code = 400, mixed $errors = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data'    => null,
            'errors'  => $errors,
        ], $code);
    }
}