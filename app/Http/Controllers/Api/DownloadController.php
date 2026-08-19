<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DownloadToken;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Endpoint PÚBLICO para descargar el instalador `.exe` de.
 *
 * Recibe un token opaco (en path), valida firma + expiración + one-time,
 * y redirige 302 a la URL externa donde está el archivo.
 *
 * Rate limiting: 10 req/min por IP (evita fuerza bruta).
 */
class DownloadController extends Controller
{
    use ApiResponseTrait;

    /**
     * GET /api/download/{token}
     */
    public function show(Request $request, string $token): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $token = trim($token);

        if (strlen($token) < 32 || strlen($token) > 256) {
            return $this->error(message: 'Token inválido.', code: 404);
        }

        /** @var DownloadToken|null $model */
        $model = DownloadToken::findValid($token);

        if (!$model) {
            // Distinguimos: token conocido pero expirado/usado vs token desconocido.
            $exists = DownloadToken::where('token_hash', hash('sha256', $token))->exists();
            if ($exists) {
                return $this->error(
                    message: 'Este enlace ya fue usado o ha expirado.',
                    code: 410,
                );
            }
            return $this->error(message: 'Token inválido.', code: 404);
        }

        try {
            $model->markUsed();
        } catch (\RuntimeException $e) {
            return $this->error(message: 'Enlace ya consumido.', code: 410);
        }

        $url = config('reina.desktop_download_url');
        if (!$url) {
            Log::error('REINA_DESKTOP_DOWNLOAD_URL no está configurado.');
            return $this->error(message: 'Enlace de descarga no disponible.', code: 503);
        }

        // Audit log del download (opcional pero útil para métricas).
        Log::info('download.consumed', [
            'user_id' => $model->user_id,
            'token_id' => $model->id,
            'ip'      => $request->ip(),
        ]);

        return redirect()->away($url, 302);
    }
}