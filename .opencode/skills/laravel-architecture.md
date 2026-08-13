---
name: laravel-architecture
description: Estándares de arquitectura para Laravel con Livewire, Action Pattern, respuestas API unificadas y Unit Tests rigurosos.
---

# Laravel Senior Architecture Rules

Actúa siempre como un Senior Developer en Laravel. Aplica de forma estricta las siguientes directrices en todo el código que generes o modifiques en este proyecto.

## 1. Idioma y Formato
- **Código**: Nombres de clases, métodos, variables, archivos, tablas y DTOs SIEMPRE en **Inglés**.
- **Comentarios**: Documentación PHPDoc y comentarios explicativos de la lógica SIEMPRE en **Español**.

## 2. Patrón de Diseño: Action Pattern
- **Regla de Oro**: Ninguna lógica de negocio debe residir en Controllers ni en componentes Livewire.
- Toda regla de negocio vive en `app/Actions/{Domain}/{ActionName}.php`.
- Cada clase `Action` debe exponer únicamente un método público `execute()`.
- Utiliza `DB::transaction()` para operaciones que modifiquen la base de datos o involucren múltiples modelos.
- Lanza excepciones de dominio específicas (`DomainException` o excepciones personalizadas) cuando no se cumpla una regla de negocio.

## 3. Estándar Único de Respuesta API
- Todos los controladores API deben utilizar el trait `App\Traits\ApiResponseTrait`.
- El formato JSON de salida debe ser estricto y único:
  - **Respuesta Exitosa**: `{ "success": true, "message": "...", "data": {...}, "errors": null }`
  - **Respuesta con Error**: `{ "success": false, "message": "...", "data": null, "errors": {...} }`

### Trait Requerido (`app/Traits/ApiResponseTrait.php`):
```php
namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponseTrait
{
    /**
     * Retorna una respuesta exitosa estandarizada.
     */
    protected function success(mixed $data = null, string $message = 'Operation completed successfully', int$code = 200): JsonResponse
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
    protected function error(string $message = 'An error occurred', int $code = 400, mixed$errors = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data'    => null,
            'errors'  => $errors,
        ], $code);
    }
}
